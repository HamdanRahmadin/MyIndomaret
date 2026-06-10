<?php

namespace App\Livewire\Pos;

use Livewire\Component;
use App\Models\Transaction;
use App\Models\Product;
use App\Models\ReturnPenjualan;
use App\Models\ReturnItem;
use App\Models\StockMutationLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Attributes\Title;

#[Title('Retur Penjualan - My Indomaret')]
class Returns extends Component
{
    public string $invoice_search = '';
    public ?Transaction $transaction = null;
    
    // Selection state
    public int $selected_item_id = 0; // TransactionItem ID
    public int $return_qty = 1;
    public string $kondisi_barang = 'bagus'; // 'bagus' or 'rusak'
    public string $alasan = '';

    // Temp returns list before saving
    public array $return_items = []; // array of ['transaction_item_id' => int, 'product_id' => int, 'name' => string, 'price' => float, 'qty' => int, 'kondisi' => string]

    public function searchInvoice()
    {
        $this->transaction = null;
        $this->return_items = [];
        $this->resetItemInput();

        $tx = Transaction::with(['items.product'])
            ->where('invoice_number', trim($this->invoice_search))
            ->first();

        if (!$tx) {
            session()->flash('error', 'Nomor invoice tidak ditemukan.');
            return;
        }

        // Cek apakah invoice ini sudah pernah diretur sebelumnya (1 invoice = 1 retur saja)
        if (ReturnPenjualan::where('transaction_id', $tx->id)->exists()) {
            session()->flash('error', 'Invoice ini sudah pernah diproses retur sebelumnya. Satu invoice hanya dapat diretur satu kali.');
            return;
        }

        $this->transaction = $tx;
    }

    public function addItem()
    {
        $this->validate([
            'selected_item_id' => 'required|exists:transaction_items,id',
            'return_qty' => 'required|integer|min:1',
            'kondisi_barang' => 'required|in:bagus,rusak',
        ]);

        $item = $this->transaction->items->firstWhere('id', $this->selected_item_id);
        
        // Validation return quantity cannot exceed purchased quantity
        if ($this->return_qty > $item->quantity) {
            session()->flash('error', 'Jumlah retur melebihi jumlah barang yang dibeli.');
            return;
        }

        // Check if already in returns list
        foreach ($this->return_items as $index => $rItem) {
            if ($rItem['transaction_item_id'] == $this->selected_item_id && $rItem['kondisi'] == $this->kondisi_barang) {
                if ($rItem['qty'] + $this->return_qty > $item->quantity) {
                    session()->flash('error', 'Total retur melebihi jumlah barang yang dibeli.');
                    return;
                }
                $this->return_items[$index]['qty'] += $this->return_qty;
                return;
            }
        }

        $this->return_items[] = [
            'transaction_item_id' => $item->id,
            'product_id' => $item->product_id,
            'name' => $item->product->name,
            'sku' => $item->product->sku,
            'price' => (float)$item->harga_jual_snapshot,
            'qty' => $this->return_qty,
            'kondisi' => $this->kondisi_barang,
        ];

        $this->resetItemInput();
    }

    private function resetItemInput()
    {
        $this->selected_item_id = 0;
        $this->return_qty = 1;
        $this->kondisi_barang = 'bagus';
    }

    public function removeItem(int $index)
    {
        unset($this->return_items[$index]);
        $this->return_items = array_values($this->return_items);
    }

    public function calculateTotalRefund(): float
    {
        $total = 0;
        foreach ($this->return_items as $item) {
            $total += $item['qty'] * $item['price'];
        }
        return $total;
    }

    public function submit()
    {
        if (count($this->return_items) === 0) return;

        $this->validate([
            'alasan' => 'required|min:5',
        ]);

        DB::transaction(function() {
            $totalRefund = $this->calculateTotalRefund();

            // 1. Create Return Master Record
            $retur = ReturnPenjualan::create([
                'transaction_id' => $this->transaction->id,
                'user_id' => auth()->id(),
                'tanggal_retur' => Carbon::now(),
                'alasan' => $this->alasan,
                'total_refund' => $totalRefund,
            ]);

            // 2. Loop return items
            foreach ($this->return_items as $item) {
                // Save Detail
                ReturnItem::create([
                    'return_id' => $retur->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['qty'],
                    'kondisi_barang' => $item['kondisi'],
                ]);

                // Stock update & Mutation Log ONLY if condition is 'bagus'
                $product = Product::find($item['product_id']);
                $stokAwal = $product->stok;

                if ($item['kondisi'] === 'bagus') {
                    $stokAkhir = $stokAwal + $item['qty'];
                    $product->stok = $stokAkhir;
                    $product->save();

                    // Mutation Log: retur_baik
                    StockMutationLog::create([
                        'product_id' => $item['product_id'],
                        'stok_awal' => $stokAwal,
                        'jumlah_perubahan' => $item['qty'],
                        'stok_akhir' => $stokAkhir,
                        'tipe_kejadian' => 'retur_baik',
                        'referensi_id' => $retur->id,
                        'user_id' => auth()->id(),
                    ]);
                } else {
                    // Condition is 'rusak': stock stays same, logged as 'retur_rusak' (loss write-off)
                    StockMutationLog::create([
                        'product_id' => $item['product_id'],
                        'stok_awal' => $stokAwal,
                        'jumlah_perubahan' => 0,
                        'stok_akhir' => $stokAwal,
                        'tipe_kejadian' => 'retur_rusak',
                        'referensi_id' => $retur->id,
                        'user_id' => auth()->id(),
                    ]);
                }
            }
        });

        session()->flash('success', 'Retur penjualan berhasil diproses. Silakan serahkan uang refund sebesar Rp ' . number_format($this->calculateTotalRefund(), 0, ',', '.') . ' ke pelanggan.');
        
        $this->transaction = null;
        $this->return_items = [];
        $this->alasan = '';
        $this->invoice_search = '';
        $this->resetItemInput();
    }

    public function render()
    {
        return view('livewire.pos.returns')->layout('layouts.app');
    }
}
