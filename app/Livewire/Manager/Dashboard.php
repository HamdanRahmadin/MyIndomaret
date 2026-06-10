<?php

namespace App\Livewire\Manager;

use Livewire\Component;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Attributes\Title;

#[Title('Dashboard Analitik - My Indomaret')]
class Dashboard extends Component
{
    public function render()
    {
        // 1. Core financial stats
        $totalRevenue = (float)Transaction::sum('total_bayar');
        
        // Calculate HPP: sum of actual purchase price snapshot * qty
        $totalHpp = (float)TransactionItem::sum(DB::raw('harga_beli_snapshot * quantity'));
        
        $grossProfit = $totalRevenue - $totalHpp;
        $profitMargin = $totalRevenue > 0 ? ($grossProfit / $totalRevenue) * 100 : 0.00;

        $totalTransactions = Transaction::count();

        // 2. Low stock warning count
        $lowStockCount = Product::whereColumn('stok', '<=', 'stok_minimum')->count();

        // 3. Top 5 Best Selling Items
        $topProducts = TransactionItem::select('product_id', DB::raw('SUM(quantity) as total_qty'))
            ->with('product')
            ->groupBy('product_id')
            ->orderBy('total_qty', 'desc')
            ->take(5)
            ->get();

        // 4. Sales Trends (last 7 days)
        $salesTrend = Transaction::select(
                DB::raw("DATE(created_at) as date"),
                DB::raw("SUM(total_bayar) as total")
            )
            ->where('created_at', '>=', Carbon::now()->subDays(6))
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get()
            ->pluck('total', 'date')
            ->toArray();

        // Ensure 7 days are represented in sales trend
        $formattedTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->format('Y-m-d');
            $formattedTrend[$date] = $salesTrend[$date] ?? 0.00;
        }

        return view('livewire.manager.dashboard', compact(
            'totalRevenue',
            'grossProfit',
            'profitMargin',
            'totalTransactions',
            'lowStockCount',
            'topProducts',
            'formattedTrend'
        ))->layout('layouts.app');
    }
}
