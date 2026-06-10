<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Kelola Pengguna - My Indomaret')]
class Users extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    
    // Form Inputs
    public string $email = '';
    public string $username = '';
    public string $password = '';
    public string $role = 'kasir';
    public string $status = 'active';

    public ?int $selectedId = null;
    public bool $isEditMode = false;

    protected function rules()
    {
        $rules = [
            'email' => 'required|email|unique:users,email,' . $this->selectedId,
            'username' => 'required|alpha_dash|min:3|unique:users,username,' . $this->selectedId,
            'role' => 'required|in:admin,kasir,manager',
            'status' => 'required|in:active,inactive',
        ];

        if (!$this->isEditMode) {
            $rules['password'] = 'required|min:8';
        } else {
            $rules['password'] = 'nullable|min:8';
        }

        return $rules;
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function resetFields()
    {
        $this->email = '';
        $this->username = '';
        $this->password = '';
        $this->role = 'kasir';
        $this->status = 'active';
        $this->selectedId = null;
        $this->isEditMode = false;
        $this->resetValidation();
    }

    public function save()
    {
        $this->validate();

        $data = [
            'email' => $this->email,
            'username' => $this->username,
            'role' => $this->role,
            'status' => $this->status,
        ];

        if (!empty($this->password)) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->isEditMode) {
            $user = User::find($this->selectedId);
            
            // Prevent self-deactivation or self-role change
            if ($user->id === auth()->id() && $this->status === 'inactive') {
                session()->flash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
                return;
            }

            $user->update($data);
            session()->flash('success', 'User berhasil diupdate.');
            if ($user->id === auth()->id()) {
                return $this->redirect(route('manager.users'), navigate: true);
            }
        } else {
            User::create($data);
            session()->flash('success', 'User berhasil ditambahkan.');
        }

        $this->resetFields();
    }

    public function edit(int $id)
    {
        $user = User::findOrFail($id);
        $this->selectedId = $id;
        $this->email = $user->email;
        $this->username = $user->username ?? '';
        $this->role = $user->role;
        $this->status = $user->status;
        $this->password = '';
        $this->isEditMode = true;
        $this->resetValidation();
    }

    public function delete(int $id)
    {
        if ($id === auth()->id()) {
            session()->flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
            return;
        }

        $user = User::findOrFail($id);
        
        // Comprehensive relationship checks
        if ($user->transactions()->count() > 0) {
            session()->flash('error', 'User tidak dapat dihapus karena memiliki riwayat transaksi penjualan.');
            return;
        }

        if ($user->cashierSessions()->count() > 0) {
            session()->flash('error', 'User tidak dapat dihapus karena memiliki riwayat shift/sesi kasir.');
            return;
        }

        if ($user->stockIns()->count() > 0 || $user->stockAdjustments()->count() > 0 || $user->stockMutationLogs()->count() > 0) {
            session()->flash('error', 'User tidak dapat dihapus karena memiliki riwayat mutasi stok / operasional gudang.');
            return;
        }

        try {
            $user->delete();
            session()->flash('success', 'User berhasil dihapus.');
        } catch (\Exception $e) {
            session()->flash('error', 'User tidak dapat dihapus karena terikat dengan data penting lain di database.');
        }
        $this->resetPage();
    }

    public function render()
    {
        $users = User::where(function($q) {
                $q->where('email', 'like', '%' . $this->search . '%')
                  ->orWhere('username', 'like', '%' . $this->search . '%');
            })
            ->orderBy('username', 'asc')
            ->paginate(10);

        return view('livewire.admin.users', compact('users'))->layout('layouts.app');
    }
}
