<?php

namespace App\Livewire\Pos;

use Livewire\Component;
use App\Models\CashierSession;
use App\Models\Transaction;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Riwayat Shift & Transaksi - My Indomaret')]
class History extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public function render()
    {
        $sessions = CashierSession::where('user_id', auth()->id())
            ->latest()
            ->paginate(5, ['*'], 'sessionsPage');

        $transactions = Transaction::where('user_id', auth()->id())
            ->latest('id')
            ->paginate(10, ['*'], 'transactionsPage');

        return view('livewire.pos.history', compact('sessions', 'transactions'))->layout('layouts.app');
    }
}
