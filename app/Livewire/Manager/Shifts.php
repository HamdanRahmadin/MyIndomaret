<?php

namespace App\Livewire\Manager;

use Livewire\Component;
use App\Models\CashierSession;
use App\Models\User;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Laporan Shift Kasir - My Indomaret')]
class Shifts extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $startDate = '';
    public string $endDate = '';
    public ?int $filterCashier = null;

    public function mount()
    {
        // Default to current month range
        $this->startDate = date('Y-m-01');
        $this->endDate = date('Y-m-d');
    }

    public function updating($property)
    {
        if (in_array($property, ['startDate', 'endDate', 'filterCashier'])) {
            $this->resetPage();
        }
    }

    public function resetFilters()
    {
        $this->startDate = date('Y-m-01');
        $this->endDate = date('Y-m-d');
        $this->filterCashier = null;
        $this->resetPage();
    }

    public function render()
    {
        $query = CashierSession::with('user');

        if ($this->startDate) {
            $query->whereDate('waktu_buka', '>=', $this->startDate);
        }

        if ($this->endDate) {
            $query->whereDate('waktu_buka', '<=', $this->endDate);
        }

        if ($this->filterCashier) {
            $query->where('user_id', $this->filterCashier);
        }

        $sessions = $query->latest('waktu_buka')->paginate(10);

        // Get cashiers for dropdown
        $cashiers = User::where('role', 'kasir')->orderBy('username', 'asc')->get();

        return view('livewire.manager.shifts', compact('sessions', 'cashiers'))->layout('layouts.app');
    }
}
