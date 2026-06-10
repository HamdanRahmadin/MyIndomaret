<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Category;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Kelola Kategori - My Indomaret')]
class Categories extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public string $name = '';
    public ?int $selectedId = null;
    public bool $isEditMode = false;

    protected array $rules = [
        'name' => 'required|min:3|unique:categories,name',
    ];

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function resetFields()
    {
        $this->name = '';
        $this->selectedId = null;
        $this->isEditMode = false;
        $this->resetValidation();
    }

    public function save()
    {
        $rules = $this->rules;
        if ($this->isEditMode) {
            $rules['name'] = 'required|min:3|unique:categories,name,' . $this->selectedId;
        }
        
        $this->validate($rules);

        if ($this->isEditMode) {
            $category = Category::find($this->selectedId);
            $category->update(['name' => $this->name]);
            session()->flash('success', 'Kategori berhasil diupdate.');
        } else {
            Category::create(['name' => $this->name]);
            session()->flash('success', 'Kategori berhasil ditambahkan.');
        }

        $this->resetFields();
    }

    public function edit(int $id)
    {
        $category = Category::findOrFail($id);
        $this->selectedId = $id;
        $this->name = $category->name;
        $this->isEditMode = true;
        $this->resetValidation();
    }

    public function delete(int $id)
    {
        $category = Category::findOrFail($id);
        
        // Prevent deletion if category contains products
        if ($category->products()->count() > 0) {
            session()->flash('error', 'Kategori tidak dapat dihapus karena masih memiliki produk.');
            return;
        }

        $category->delete();
        session()->flash('success', 'Kategori berhasil dihapus.');
        $this->resetPage();
    }

    public function render()
    {
        $categories = Category::where('name', 'like', '%' . $this->search . '%')
            ->orderBy('name', 'asc')
            ->paginate(5);

        return view('livewire.admin.categories', compact('categories'))->layout('layouts.app');
    }
}
