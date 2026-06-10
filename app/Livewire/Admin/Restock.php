<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockInItem;
use App\Models\StockMutationLog;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;

#[Title('Restock Supplier - My Indomaret')]
class Restock extends Component
{
    public string $invoice_number = '';
    public int $supplier_id = 0;
    
    // Dynamic lists of items
    public array $items = []; // array of ['product_id' => int, 'quantity' => int, 'harga_beli_aktual' => float]
    
    // Auxiliary fields for adding item
    public int $selected_product_id = 0;
    public int $qty = 1;
    public float $price = 0.00;

    protected array $rules = [
        'invoice_number' => 'required|unique:stock_ins,invoice_number',
        'supplier_id' => 'required|exists:suppliers,id',
        'items' => 'required|array|min:1',
        'items.*.product_id' => 'required|exists:products,id',
        'items.*.quantity' => 'required|integer|min:1',
        'items.*.harga_beli_aktual' => 'required|numeric|min:0',
    ];

    public function updatedSupplierId()
    {
        $this->items = []; // reset items when supplier changes
        $this->selected_product_id = 0;
        $this->price = 0.00;
    }

    public function updatedSelectedProductId($value)
    {
        if ($value) {
            $product = Product::find($value);
            if ($product) {
                $this->price = $product->harga_beli;
            }
        } else {
            $this->price = 0.00;
        }
    }

    public function addItem()
    {
        $this->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'selected_product_id' => 'required|exists:products,id',
            'qty' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
        ]);

        // Check if product already exists in list
        foreach ($this->items as $index => $item) {
            if ($item['product_id'] == $this->selected_product_id) {
                $this->items[$index]['quantity'] += $this->qty;
                // Update to latest price input
                $this->items[$index]['harga_beli_aktual'] = $this->price;
                $this->resetItemInput();
                return;
            }
        }

        $product = Product::findOrFail($this->selected_product_id);
        
        $this->items[] = [
            'product_id' => $this->selected_product_id,
            'name' => $product->name,
            'sku' => $product->sku,
            'quantity' => $this->qty,
            'harga_beli_aktual' => $this->price,
        ];

        $this->resetItemInput();
    }

    private function resetItemInput()
    {
        $this->selected_product_id = 0;
        $this->qty = 1;
        $this->price = 0.00;
    }

    public function removeItem(int $index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function calculateTotal(): float
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item['quantity'] * $item['harga_beli_aktual'];
        }
        return $total;
    }

    public function submit()
    {
        $this->validate();

        DB::transaction(function() {
            $totalHarga = $this->calculateTotal();

            // 1. Create Stock In
            $stockIn = StockIn::create([
                'invoice_number' => $this->invoice_number,
                'supplier_id' => $this->supplier_id,
                'user_id' => auth()->id(),
                'total_harga' => $totalHarga,
            ]);

            // 2. Loop items
            foreach ($this->items as $item) {
                // Add Stock In Detail
                StockInItem::create([
                    'stock_in_id' => $stockIn->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'harga_beli_aktual' => $item['harga_beli_aktual'],
                ]);

                // Update Product stock & HPP harga_beli if actual price is different
                $product = Product::find($item['product_id']);
                $stokAwal = $product->stok;
                $stokAkhir = $stokAwal + $item['quantity'];

                $product->stok = $stokAkhir;
                // If actual restock buy price changes, update product buy price (snapshot HPP update)
                $product->harga_beli = $item['harga_beli_aktual'];
                $product->save();

                // Create stock mutation log
                StockMutationLog::create([
                    'product_id' => $item['product_id'],
                    'stok_awal' => $stokAwal,
                    'jumlah_perubahan' => $item['quantity'],
                    'stok_akhir' => $stokAkhir,
                    'tipe_kejadian' => 'barang_masuk',
                    'referensi_id' => $stockIn->id,
                    'user_id' => auth()->id(),
                ]);
            }
        });

        session()->flash('success', 'Barang masuk dari supplier berhasil dicatat dan stok telah diupdate.');
        
        $this->invoice_number = '';
        $this->supplier_id = 0;
        $this->items = [];
        $this->resetItemInput();
    }

    public function render()
    {
        $suppliers = Supplier::orderBy('name', 'asc')->get();
        // Products filter based on active supplier
        $products = [];
        if ($this->supplier_id > 0) {
            $products = Product::where('supplier_id', $this->supplier_id)->orderBy('name', 'asc')->get();
        }

        return view('livewire.admin.restock', compact('suppliers', 'products'))->layout('layouts.app');
    }
}
