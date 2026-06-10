<?php

namespace App\Livewire\Pos;

use Livewire\Component;
use App\Models\Product;
use App\Models\CashierSession;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\StockMutationLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Attributes\Title;

#[Title('POS Kasir - My Indomaret')]
class PosConsole extends Component
{
    // Session states
    public ?CashierSession $activeSession = null;
    public float $kas_awal_input = 0.00;
    public float $kas_akhir_input = 0.00;

    // Cart states
    public array $cart = []; // array of ['product_id' => int, 'name' => string, 'sku' => string, 'price' => float, 'qty' => int, 'harga_beli' => float]
    public string $barcode_input = '';
    public string $search_input = '';
    public array $search_results = [];
    
    // Checkout states
    public float $diskon_input = 0.00;
    public string $diskon_tipe = 'nominal'; // 'nominal' or 'persen'
    public string $metode_pembayaran = 'tunai';
    public float $nominal_bayar = 0.00;
    
    // Print receipt state
    public ?Transaction $printedTransaction = null;
    public bool $showReceiptModal = false;

    public function mount()
    {
        $this->loadActiveSession();
        $this->cart = session()->get('pos_cart', []);
        $this->calculateTotals();
    }

    public function loadActiveSession()
    {
        $this->activeSession = CashierSession::where('user_id', auth()->id())
            ->where('status', 'open')
            ->first();
    }

    public function bukaShift()
    {
        $this->validate([
            'kas_awal_input' => 'required|numeric|min:0',
        ]);

        $this->activeSession = CashierSession::create([
            'user_id' => auth()->id(),
            'waktu_buka' => Carbon::now(),
            'kas_awal' => $this->kas_awal_input,
            'status' => 'open',
        ]);

        session()->flash('success', 'Shift kasir berhasil dibuka.');
    }

    public function tutupShift()
    {
        if (!$this->activeSession) return;

        $this->validate([
            'kas_akhir_input' => 'required|numeric|min:0',
        ]);

        // Calculate sales from database for security
        $totalPenjualan = Transaction::where('cashier_session_id', $this->activeSession->id)
            ->sum('total_bayar');

        $expectedCash = $this->activeSession->kas_awal + $totalPenjualan;
        $selisih = $this->kas_akhir_input - $expectedCash;

        $this->activeSession->update([
            'waktu_tutup' => Carbon::now(),
            'kas_akhir' => $this->kas_akhir_input,
            'total_penjualan_sistem' => $totalPenjualan,
            'selisih' => $selisih,
            'status' => 'closed',
        ]);

        session()->forget('pos_cart');
        $this->activeSession = null;
        $this->cart = [];
        $this->kas_awal_input = 0.00;
        $this->kas_akhir_input = 0.00;

        session()->flash('success', 'Shift kasir ditutup. Sesi telah dikunci.');
    }

    public function updatedBarcodeInput()
    {
        if (empty($this->barcode_input)) return;

        $product = Product::where('barcode', $this->barcode_input)->first();
        if ($product) {
            $this->addToCart($product->id);
            $this->barcode_input = '';
        }
    }

    public function updatedSearchInput()
    {
        if (strlen($this->search_input) >= 2) {
            $this->search_results = Product::where('name', 'like', '%' . $this->search_input . '%')
                ->orWhere('sku', 'like', '%' . $this->search_input . '%')
                ->take(5)
                ->get()
                ->toArray();
        } else {
            $this->search_results = [];
        }
    }

    public function selectProduct(int $productId)
    {
        $this->addToCart($productId);
        $this->search_input = '';
        $this->search_results = [];
    }

    public function addToCart(int $productId)
    {
        $product = Product::find($productId);
        if (!$product) return;

        if ($product->stok <= 0) {
            session()->flash('error', 'Stok produk ' . $product->name . ' habis.');
            return;
        }

        // Check if already in cart
        if (isset($this->cart[$productId])) {
            if ($this->cart[$productId]['qty'] + 1 > $product->stok) {
                session()->flash('error', 'Stok produk tidak mencukupi.');
                return;
            }
            $this->cart[$productId]['qty']++;
        } else {
            $this->cart[$productId] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => (float)$product->harga_jual,
                'harga_beli' => (float)$product->harga_beli,
                'qty' => 1,
            ];
        }

        $this->saveCart();
    }

    public function updateQty(int $productId, int $qty)
    {
        if ($qty <= 0) {
            $this->removeFromCart($productId);
            return;
        }

        $product = Product::find($productId);
        if ($qty > $product->stok) {
            session()->flash('error', 'Stok produk tidak mencukupi.');
            return;
        }

        if (isset($this->cart[$productId])) {
            $this->cart[$productId]['qty'] = $qty;
            $this->saveCart();
        }
    }

    public function removeFromCart(int $productId)
    {
        if (isset($this->cart[$productId])) {
            unset($this->cart[$productId]);
            $this->saveCart();
        }
    }

    private function saveCart()
    {
        session()->put('pos_cart', $this->cart);
        $this->calculateTotals();
    }

    public float $subtotal = 0.00;
    public float $diskon = 0.00;
    public float $total_bayar = 0.00;
    public float $kembalian = 0.00;

    public function calculateTotals()
    {
        $this->subtotal = 0;
        foreach ($this->cart as $item) {
            $this->subtotal += $item['price'] * $item['qty'];
        }

        if ($this->diskon_tipe === 'persen') {
            $this->diskon = $this->subtotal * ($this->diskon_input / 100);
        } else {
            $this->diskon = $this->diskon_input;
        }

        $this->total_bayar = max(0, $this->subtotal - $this->diskon);
        
        // Auto set nominal_bayar for cashless payments
        if ($this->metode_pembayaran !== 'tunai') {
            $this->nominal_bayar = $this->total_bayar;
        }

        $this->kembalian = max(0, $this->nominal_bayar - $this->total_bayar);
    }

    public function updatedDiskonInput() { $this->calculateTotals(); }
    public function updatedDiskonTipe() { $this->calculateTotals(); }
    public function updatedMetodePembayaran() { $this->calculateTotals(); }
    public function updatedNominalBayar() { $this->calculateTotals(); }

    public function checkout()
    {
        if (count($this->cart) === 0) return;
        if (!$this->activeSession) return;

        $this->calculateTotals();

        if ($this->nominal_bayar < $this->total_bayar) {
            session()->flash('error', 'Uang pembayaran kurang.');
            return;
        }

        DB::transaction(function() {
            // Generate Invoice number — locked read to prevent race condition
            $today = Carbon::now()->format('Ymd');
            // Lock the latest invoice row for this date to serialize concurrent checkouts
            $maxTodayInvoice = DB::table('transactions')
                ->where('invoice_number', 'like', 'INV-' . $today . '-%')
                ->lockForUpdate()
                ->count();
            $invoiceNumber = 'INV-' . $today . '-' . str_pad($maxTodayInvoice + 1, 4, '0', STR_PAD_LEFT);

            // 1. Save Transaction record
            $transaction = Transaction::create([
                'cashier_session_id' => $this->activeSession->id,
                'user_id' => auth()->id(),
                'invoice_number' => $invoiceNumber,
                'subtotal' => $this->subtotal,
                'diskon' => $this->diskon,
                'total_bayar' => $this->total_bayar,
                'nominal_bayar' => $this->nominal_bayar,
                'kembalian' => $this->kembalian,
                'metode_pembayaran' => $this->metode_pembayaran,
            ]);

            // 2. Loop and save items
            foreach ($this->cart as $item) {
                // Save item snapshot
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['product_id'],
                    'harga_beli_snapshot' => $item['harga_beli'],
                    'harga_jual_snapshot' => $item['price'],
                    'quantity' => $item['qty'],
                    'subtotal' => $item['price'] * $item['qty'],
                ]);

                // Reduce inventory stock
                $product = Product::find($item['product_id']);
                $stokAwal = $product->stok;
                $stokAkhir = max(0, $stokAwal - $item['qty']);
                $product->stok = $stokAkhir;
                $product->save();

                // Save stock mutation log
                StockMutationLog::create([
                    'product_id' => $item['product_id'],
                    'stok_awal' => $stokAwal,
                    'jumlah_perubahan' => -$item['qty'],
                    'stok_akhir' => $stokAkhir,
                    'tipe_kejadian' => 'penjualan',
                    'referensi_id' => $transaction->id,
                    'user_id' => auth()->id(),
                ]);
            }

            $this->printedTransaction = $transaction;
            $this->showReceiptModal = true;
        });

        // Clear cart
        session()->forget('pos_cart');
        $this->cart = [];
        $this->diskon_input = 0.00;
        $this->nominal_bayar = 0.00;
        $this->calculateTotals();
        session()->flash('success', 'Transaksi berhasil disimpan.');
    }

    public function closeReceiptModal()
    {
        $this->showReceiptModal = false;
        $this->printedTransaction = null;
    }

    public function addToCartByBarcode(string $barcode)
    {
        $product = Product::where('barcode', trim($barcode))->first();
        if (!$product) {
            $this->dispatch('scanner-error', 'Produk dengan barcode ' . $barcode . ' tidak ditemukan.');
            return;
        }

        if ($product->stok <= 0) {
            $this->dispatch('scanner-error', 'Stok produk ' . $product->name . ' habis.');
            return;
        }

        $productId = $product->id;

        // Check if already in cart
        if (isset($this->cart[$productId])) {
            if ($this->cart[$productId]['qty'] + 1 > $product->stok) {
                $this->dispatch('scanner-error', 'Stok produk ' . $product->name . ' tidak mencukupi.');
                return;
            }
            $this->cart[$productId]['qty']++;
        } else {
            $this->cart[$productId] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'price' => (float)$product->harga_jual,
                'harga_beli' => (float)$product->harga_beli,
                'qty' => 1,
            ];
        }

        $this->saveCart();
        $this->dispatch('scanner-success', 'Produk ' . $product->name . ' berhasil ditambahkan.');
    }

    public function render()
    {
        $popularProducts = Product::where('stok', '>', 0)->take(8)->get();
        return view('livewire.pos.pos-console', [
            'popularProducts' => $popularProducts
        ])->layout('layouts.app');
    }
}
