<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockMutationLog;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Attributes\Title;

#[Title('Stock Opname - My Indomaret')]
class Opname extends Component
{
    public int $product_id = 0;
    public int $stok_sistem = 0;
    public int $stok_fisik = 0;
    public int $selisih = 0;
    public string $alasan = '';

    protected array $rules = [
        'product_id' => 'required|exists:products,id',
        'stok_fisik' => 'required|integer|min:0',
        'alasan' => 'required|min:5',
    ];

    public function updatedProductId($value)
    {
        if ($value) {
            $product = Product::find($value);
            if ($product) {
                $this->stok_sistem = $product->stok;
                $this->stok_fisik = $product->stok;
                $this->selisih = 0;
            }
        } else {
            $this->resetCalculations();
        }
    }

    public function updatedStokFisik($value)
    {
        if ($value !== '') {
            $this->selisih = (int)$value - $this->stok_sistem;
        } else {
            $this->selisih = 0;
        }
    }

    private function resetCalculations()
    {
        $this->product_id = 0;
        $this->stok_sistem = 0;
        $this->stok_fisik = 0;
        $this->selisih = 0;
        $this->alasan = '';
    }

    public function submit()
    {
        $this->validate();

        DB::transaction(function() {
            // 1. Create Stock Adjustment Master
            $adjustment = StockAdjustment::create([
                'user_id' => auth()->id(),
                'tanggal_opname' => Carbon::now(),
                'alasan' => $this->alasan,
            ]);

            // 2. Create Adjustment Item
            StockAdjustmentItem::create([
                'stock_adjustment_id' => $adjustment->id,
                'product_id' => $this->product_id,
                'stok_sistem' => $this->stok_sistem,
                'stok_fisik' => $this->stok_fisik,
                'selisih' => $this->selisih,
            ]);

            // 3. Update Product stock
            $product = Product::find($this->product_id);
            $stokAwal = $product->stok;
            $product->stok = $this->stok_fisik;
            $product->save();

            // 4. Create Mutation Log
            // Tipe kejadian is 'stock_opname'
            // if selisih > 0, quantity is positive, else negative
            StockMutationLog::create([
                'product_id' => $this->product_id,
                'stok_awal' => $stokAwal,
                'jumlah_perubahan' => $this->selisih,
                'stok_akhir' => $this->stok_fisik,
                'tipe_kejadian' => 'stock_opname',
                'referensi_id' => $adjustment->id,
                'user_id' => auth()->id(),
            ]);
        });

        session()->flash('success', 'Penyesuaian stok opname berhasil disimpan dan stok produk telah disesuaikan.');
        $this->resetCalculations();
    }

    public function render()
    {
        $products = Product::orderBy('name', 'asc')->get();
        return view('livewire.admin.opname', compact('products'))->layout('layouts.app');
    }
}
