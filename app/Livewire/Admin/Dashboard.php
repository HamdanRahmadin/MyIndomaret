<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\StockMutationLog;
use Livewire\Attributes\Title;

#[Title('Dashboard Operasional - My Indomaret')]
class Dashboard extends Component
{
    public function render()
    {
        $totalProducts = Product::count();
        $lowStockCount = Product::whereColumn('stok', '<=', 'stok_minimum')->count();
        $totalSuppliers = Supplier::count();
        
        $recentMutations = StockMutationLog::with(['product', 'user'])
            ->latest()
            ->take(5)
            ->get();

        $criticalProducts = Product::whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('stok', 'asc')
            ->take(5)
            ->get();

        return view('livewire.admin.dashboard', compact(
            'totalProducts',
            'lowStockCount',
            'totalSuppliers',
            'recentMutations',
            'criticalProducts'
        ))->layout('layouts.app');
    }
}
