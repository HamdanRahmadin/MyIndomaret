<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Product;
use App\Models\Category;
use App\Models\Supplier;
use Livewire\WithPagination;
use Livewire\Attributes\Title;

#[Title('Kelola Produk - My Indomaret')]
class Products extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $search = '';
    public ?int $filterCategory = null;
    
    // Form Inputs
    public string $barcode = '';
    public string $sku = '';
    public string $name = '';
    public string $description = '';
    public int $category_id = 0;
    public ?int $supplier_id = null;
    public float $harga_beli = 0.00;
    public float $harga_jual = 0.00;
    public int $stok_minimum = 5;

    public ?int $selectedId = null;
    public bool $isEditMode = false;

    protected function rules()
    {
        return [
            'barcode' => 'nullable|unique:products,barcode,' . $this->selectedId,
            'sku' => 'required|unique:products,sku,' . $this->selectedId,
            'name' => 'required|min:3',
            'category_id' => 'required|exists:categories,id',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'harga_beli' => 'required|numeric|min:0',
            'harga_jual' => 'required|numeric|min:0|gte:harga_beli',
            'stok_minimum' => 'required|integer|min:0',
        ];
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterCategory()
    {
        $this->resetPage();
    }

    public function generateSku(): void
    {
        // Generate a unique SKU by finding the next available number
        $counter = Product::count() + 1;
        do {
            $candidate = 'PRD-' . str_pad($counter, 4, '0', STR_PAD_LEFT);
            $exists = Product::where('sku', $candidate)->exists();
            if ($exists) {
                $counter++;
            }
        } while ($exists);

        $this->sku = $candidate;
    }

    public function resetFields()
    {
        $this->barcode = '';
        $this->sku = '';
        $this->name = '';
        $this->description = '';
        $this->category_id = 0;
        $this->supplier_id = null;
        $this->harga_beli = 0.00;
        $this->harga_jual = 0.00;
        $this->stok_minimum = 5;
        $this->selectedId = null;
        $this->isEditMode = false;
        $this->resetValidation();
    }

    public function create()
    {
        $this->resetFields();
        $this->generateSku();
    }

    public function save()
    {
        // Auto generate SKU if empty
        if (empty($this->sku)) {
            $this->generateSku();
        }

        $this->validate();

        $data = [
            'barcode' => $this->barcode ?: null,
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description ?: null,
            'category_id' => $this->category_id,
            'supplier_id' => $this->supplier_id ?: null,
            'harga_beli' => $this->harga_beli,
            'harga_jual' => $this->harga_jual,
            'stok_minimum' => $this->stok_minimum,
        ];

        if ($this->isEditMode) {
            $product = Product::find($this->selectedId);
            $product->update($data);
            session()->flash('success', 'Produk berhasil diupdate.');
        } else {
            // New products start with 0 stock (stok read-only in CRUD, updated via Restock/Opname)
            $data['stok'] = 0;
            Product::create($data);
            session()->flash('success', 'Produk berhasil ditambahkan. Silakan gunakan modul Restock Supplier untuk menambah stok.');
        }

        $this->dispatch('close-modal'); // For frontend close
        $this->resetFields();
    }

    public function edit(int $id)
    {
        $product = Product::findOrFail($id);
        $this->selectedId = $id;
        $this->barcode = $product->barcode ?? '';
        $this->sku = $product->sku;
        $this->name = $product->name;
        $this->description = $product->description ?? '';
        $this->category_id = $product->category_id;
        $this->supplier_id = $product->supplier_id;
        $this->harga_beli = $product->harga_beli;
        $this->harga_jual = $product->harga_jual;
        $this->stok_minimum = $product->stok_minimum;
        $this->isEditMode = true;
        $this->resetValidation();
    }

    public function delete(int $id)
    {
        $product = Product::findOrFail($id);
        
        // Check if product has sales transactions or stock mutation logs
        if ($product->stockMutationLogs()->where('tipe_kejadian', 'penjualan')->count() > 0) {
            session()->flash('error', 'Produk tidak dapat dihapus karena sudah memiliki riwayat penjualan.');
            return;
        }

        try {
            $product->delete();
            session()->flash('success', 'Produk berhasil dihapus.');
        } catch (\Exception $e) {
            session()->flash('error', 'Produk tidak dapat dihapus karena sedang digunakan oleh data lain di sistem (seperti restock, opname, atau retur).');
        }
        $this->resetPage();
    }

    public function render()
    {
        $query = Product::with(['category', 'supplier'])
            ->where(function($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                  ->orWhere('barcode', 'like', '%' . $this->search . '%')
                  ->orWhere('sku', 'like', '%' . $this->search . '%');
            });

        if ($this->filterCategory) {
            $query->where('category_id', $this->filterCategory);
        }

        $products = $query->orderBy('name', 'asc')->paginate(10);
        $categories = Category::orderBy('name', 'asc')->get();
        $suppliers = Supplier::orderBy('name', 'asc')->get();

        return view('livewire.admin.products', compact('products', 'categories', 'suppliers'))->layout('layouts.app');
    }
}
