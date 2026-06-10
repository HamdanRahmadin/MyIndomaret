<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Supplier;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Kelola Supplier - My Indomaret')]
class Suppliers extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $name = '';
    public string $kontak_person = '';
    public string $telepon = '';
    public string $alamat = '';
    
    public ?int $selectedId = null;
    public bool $isEditMode = false;

    protected array $rules = [
        'name' => 'required|min:3',
        'kontak_person' => 'nullable|min:2',
        'telepon' => 'nullable|numeric',
        'alamat' => 'nullable|min:5',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function resetFields()
    {
        $this->name = '';
        $this->kontak_person = '';
        $this->telepon = '';
        $this->alamat = '';
        $this->selectedId = null;
        $this->isEditMode = false;
        $this->resetValidation();
    }

    public function save()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'kontak_person' => $this->kontak_person ?: null,
            'telepon' => $this->telepon ?: null,
            'alamat' => $this->alamat ?: null,
        ];

        if ($this->isEditMode) {
            $supplier = Supplier::find($this->selectedId);
            $supplier->update($data);
            session()->flash('success', 'Supplier berhasil diupdate.');
        } else {
            Supplier::create($data);
            session()->flash('success', 'Supplier berhasil ditambahkan.');
        }

        $this->resetFields();
    }

    public function edit(int $id)
    {
        $supplier = Supplier::findOrFail($id);
        $this->selectedId = $id;
        $this->name = $supplier->name;
        $this->kontak_person = $supplier->kontak_person ?? '';
        $this->telepon = $supplier->telepon ?? '';
        $this->alamat = $supplier->alamat ?? '';
        $this->isEditMode = true;
        $this->resetValidation();
    }

    public function delete(int $id)
    {
        $supplier = Supplier::findOrFail($id);

        if ($supplier->products()->count() > 0) {
            session()->flash('error', 'Supplier tidak dapat dihapus karena masih menyuplai produk.');
            return;
        }

        $supplier->delete();
        session()->flash('success', 'Supplier berhasil dihapus.');
        $this->resetPage();
    }

    public function render()
    {
        $suppliers = Supplier::where('name', 'like', '%' . $this->search . '%')
            ->orWhere('kontak_person', 'like', '%' . $this->search . '%')
            ->orderBy('name', 'asc')
            ->paginate(5);

        return view('livewire.admin.suppliers', compact('suppliers'))->layout('layouts.app');
    }
}
