<div>
    @include('components.flash-alerts')
    @if ($isEditMode || $selectedId === 0)
        <!-- Form Add/Edit Card -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-semibold">{{ $isEditMode ? 'Edit Produk' : 'Tambah Produk Baru' }}</h5>
                <button wire:click="resetFields" class="btn-close" aria-label="Close"></button>
            </div>
            <div class="card-body">
                <form wire:submit.prevent="save">
                    <div class="row g-3">
                        <!-- Left column -->
                        <div class="col-12 col-md-6">
                            <!-- Nama Produk -->
                            <div class="mb-3">
                                <label for="prodName" class="form-label fw-semibold small text-secondary">Nama Produk</label>
                                <input wire:model="name" type="text" class="form-control @error('name') is-invalid @enderror" id="prodName" placeholder="Masukkan nama produk" required>
                                @error('name')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Barcode -->
                            <div class="mb-3">
                                <label for="prodBarcode" class="form-label fw-semibold small text-secondary">Barcode (Scan / Angka)</label>
                                <input wire:model="barcode" type="text" class="form-control @error('barcode') is-invalid @enderror" id="prodBarcode" placeholder="Scan barcode produk (kosongkan jika tidak ada)">
                                @error('barcode')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- SKU -->
                            <div class="mb-3">
                                <label for="prodSku" class="form-label fw-semibold small text-secondary">SKU (Kode Unit)</label>
                                <div class="input-group">
                                    <input wire:model="sku" type="text" class="form-control @error('sku') is-invalid @enderror" id="prodSku" placeholder="Kode SKU unik" required>
                                    <button class="btn btn-outline-secondary" type="button" wire:click="generateSku">Generate</button>
                                </div>
                                @error('sku')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Kategori -->
                            <div class="mb-3">
                                <label for="prodCategory" class="form-label fw-semibold small text-secondary">Kategori</label>
                                <select wire:model="category_id" class="form-select @error('category_id') is-invalid @enderror" id="prodCategory" required>
                                    <option value="0">-- Pilih Kategori --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Right column -->
                        <div class="col-12 col-md-6">
                            <!-- Supplier -->
                            <div class="mb-3">
                                <label for="prodSupplier" class="form-label fw-semibold small text-secondary">Supplier Utama</label>
                                <select wire:model="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" id="prodSupplier">
                                    <option value="">-- Pilih Supplier (Opsional) --</option>
                                    @foreach($suppliers as $sup)
                                        <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Harga Beli -->
                            <div class="mb-3">
                                <label for="prodBeli" class="form-label fw-semibold small text-secondary">Harga Beli (Modal HPP)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input wire:model="harga_beli" type="number" step="0.01" class="form-control @error('harga_beli') is-invalid @enderror" id="prodBeli" required>
                                </div>
                                @error('harga_beli')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Harga Jual -->
                            <div class="mb-3">
                                <label for="prodJual" class="form-label fw-semibold small text-secondary">Harga Jual</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input wire:model="harga_jual" type="number" step="0.01" class="form-control @error('harga_jual') is-invalid @enderror" id="prodJual" required>
                                </div>
                                @error('harga_jual')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Stok Minimum -->
                            <div class="mb-3">
                                <label for="prodStokMin" class="form-label fw-semibold small text-secondary">Batas Stok Minimum</label>
                                <input wire:model="stok_minimum" type="number" class="form-control @error('stok_minimum') is-invalid @enderror" id="prodStokMin" required>
                                @error('stok_minimum')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Deskripsi -->
                        <div class="col-12">
                            <div class="mb-3">
                                <label for="prodDesc" class="form-label fw-semibold small text-secondary">Deskripsi Produk (Opsional)</label>
                                <textarea wire:model="description" class="form-control @error('description') is-invalid @enderror" id="prodDesc" rows="2"></textarea>
                                @error('description')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 justify-content-end border-top pt-3 mt-2">
                        <button type="button" wire:click="resetFields" class="btn btn-outline-secondary">Batal</button>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Simpan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Table View list -->
    <div class="card">
        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <h5 class="mb-0 fw-semibold">Daftar Produk</h5>
                <button wire:click="$set('selectedId', 0)" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Produk
                </button>
            </div>
            
            <div class="d-flex flex-column flex-sm-row gap-2" style="min-width: 400px;">
                <!-- Filter Category -->
                <select wire:model.live="filterCategory" class="form-select text-secondary small" style="max-width: 200px;">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>

                <!-- Search Input -->
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input wire:model.live="search" type="text" class="form-control border-start-0" placeholder="Cari nama, SKU, barcode...">
                </div>
            </div>
        </div>
        
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Barcode/SKU</th>
                            <th>Nama Produk</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga Beli</th>
                            <th class="text-end">Harga Jual</th>
                            <th class="text-center">Stok</th>
                            <th class="text-center">Stok Min</th>
                            <th style="width: 120px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $p)
                            <tr class="{{ $p->isStockLow() ? 'table-warning bg-warning bg-opacity-10' : '' }}">
                                <td>
                                    <span class="font-monospace text-dark d-block fw-semibold">{{ $p->barcode ?: '-' }}</span>
                                    <span class="font-monospace text-muted small">{{ $p->sku }}</span>
                                </td>
                                <td>
                                    <span class="fw-semibold text-secondary d-block">{{ $p->name }}</span>
                                    <span class="text-muted small d-block" style="font-size: 0.75rem;">Supplier: {{ $p->supplier ? $p->supplier->name : 'Tidak ada' }}</span>
                                </td>
                                <td>{{ $p->category->name }}</td>
                                <td class="text-end fw-semibold text-muted">Rp {{ number_format($p->harga_beli, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-primary">Rp {{ number_format($p->harga_jual, 0, ',', '.') }}</td>
                                <td class="text-center">
                                    <span class="fw-bold {{ $p->isStockLow() ? 'text-danger' : 'text-success' }}">{{ $p->stok }}</span>
                                </td>
                                <td class="text-center text-muted">{{ $p->stok_minimum }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <button wire:click="edit({{ $p->id }})" class="btn btn-sm btn-outline-primary btn-action" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button onclick="confirm('Apakah Anda yakin ingin menghapus produk ini?') || event.stopImmediatePropagation()" wire:click="delete({{ $p->id }})" class="btn btn-sm btn-outline-danger btn-action" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <p class="mb-0">Tidak ada produk ditemukan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        
        @if($products->hasPages())
            <div class="card-footer bg-transparent py-3">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>
