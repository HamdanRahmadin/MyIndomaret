<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use App\Models\StockMutationLog;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Kartu Mutasi Stok - My Indomaret')]
class Mutasi extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public ?int $filterProduct = null;
    public string $filterType = '';
    public string $startDate = '';
    public string $endDate = '';

    public function updatedFilterProduct()
    {
        $this->resetPage();
    }

    public function updatedFilterType()
    {
        $this->resetPage();
    }

    public function updatedStartDate()
    {
        $this->resetPage();
    }

    public function updatedEndDate()
    {
        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->filterProduct = null;
        $this->filterType = '';
        $this->startDate = '';
        $this->endDate = '';
        $this->resetPage();
    }

    public function render()
    {
        $query = StockMutationLog::with(['product', 'user']);

        if ($this->filterProduct) {
            $query->where('product_id', $this->filterProduct);
        }

        if ($this->filterType) {
            $query->where('tipe_kejadian', $this->filterType);
        }

        if ($this->startDate) {
            $query->whereDate('created_at', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $query->whereDate('created_at', '<=', $this->endDate);
        }

        $logs = $query->latest('id')->paginate(15);
        $products = Product::orderBy('name', 'asc')->get();

        return view('livewire.admin.mutasi', compact('logs', 'products'))->layout('layouts.app');
    }
}
