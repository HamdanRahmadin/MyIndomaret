<?php

namespace App\Livewire\Manager;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;

#[Title('Laporan Keuangan & Laba Kotor - My Indomaret')]
class Reports extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $startDate = '';
    public string $endDate = '';
    public ?int $filterCashier = null;
    public string $filterPayment = '';

    public function mount()
    {
        // Default to current month range
        $this->startDate = date('Y-m-01');
        $this->endDate = date('Y-m-d');
    }

    public function resetFilters()
    {
        $this->startDate = date('Y-m-01');
        $this->endDate = date('Y-m-d');
        $this->filterCashier = null;
        $this->filterPayment = '';
        $this->resetPage();
    }

    public function updating($property)
    {
        if (in_array($property, ['startDate', 'endDate', 'filterCashier', 'filterPayment'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $query = Transaction::with(['user', 'items.product']);

        if ($this->startDate) {
            $query->whereDate('created_at', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $query->whereDate('created_at', '<=', $this->endDate);
        }

        if ($this->filterCashier) {
            $query->where('user_id', $this->filterCashier);
        }

        if ($this->filterPayment) {
            $query->where('metode_pembayaran', $this->filterPayment);
        }

        // Paginate the transaction list (max 50 per page) — prevents memory exhaustion on large datasets
        $transactions = $query->latest('id')->paginate(50);

        // --- Aggregate stats via SQL SUM (runs on filtered scope, not paginated) ---
        $aggregateQuery = Transaction::query();

        if ($this->startDate) {
            $aggregateQuery->whereDate('created_at', '>=', $this->startDate);
        }
        if ($this->endDate) {
            $aggregateQuery->whereDate('created_at', '<=', $this->endDate);
        }
        if ($this->filterCashier) {
            $aggregateQuery->where('user_id', $this->filterCashier);
        }
        if ($this->filterPayment) {
            $aggregateQuery->where('metode_pembayaran', $this->filterPayment);
        }

        $txIds = (clone $aggregateQuery)->pluck('id');

        $totalRevenue = (float) (clone $aggregateQuery)->sum('total_bayar');

        // HPP: sum(harga_beli_snapshot * quantity) for all items in filtered transactions
        $totalHpp = (float) TransactionItem::whereIn('transaction_id', $txIds)
            ->sum(DB::raw('harga_beli_snapshot * quantity'));

        $totalProfit = $totalRevenue - $totalHpp;

        // Append profit per transaction row for display (only for current page)
        foreach ($transactions as $tx) {
            $txHpp = 0;
            foreach ($tx->items as $item) {
                $txHpp += $item->harga_beli_snapshot * $item->quantity;
            }
            $tx->profit = $tx->total_bayar - $txHpp;
        }

        $cashiers = User::where('role', 'kasir')->orderBy('username', 'asc')->get();

        return view('livewire.manager.reports', compact(
            'transactions',
            'totalRevenue',
            'totalProfit',
            'cashiers'
        ))->layout('layouts.app');
    }
}
