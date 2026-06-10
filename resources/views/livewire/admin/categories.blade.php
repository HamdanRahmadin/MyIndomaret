<div>
    @include('components.flash-alerts')
    <div class="row g-4">
        <!-- Form input (Add / Edit) -->
        <div class="col-12 col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-semibold">{{ $isEditMode ? 'Edit Kategori' : 'Tambah Kategori' }}</h5>
                </div>
                <div class="card-body">
                    <form wire:submit.prevent="save">
                        <div class="mb-3">
                            <label for="categoryName" class="form-label fw-semibold small text-secondary">Nama Kategori</label>
                            <input wire:model="name" type="text" class="form-control @error('name') is-invalid @enderror" id="categoryName" placeholder="Masukkan nama kategori (misal: Sembako)" required>
                            @error('name')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-save me-1"></i> Simpan
                            </button>
                            @if($isEditMode || !empty($name))
                                <button type="button" class="btn btn-outline-secondary" wire:click="resetFields">
                                    Batal
                                </button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Table View list -->
        <div class="col-12 col-md-8">
            <div class="card">
                <div class="card-header d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <h5 class="mb-0 fw-semibold">Daftar Kategori</h5>
                    <div style="max-width: 250px;">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input wire:model.live="search" type="text" class="form-control border-start-0" placeholder="Cari kategori...">
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 80px;">No</th>
                                    <th>Nama Kategori</th>
                                    <th style="width: 200px;">Jumlah Produk</th>
                                    <th style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $index => $cat)
                                    <tr>
                                        <td>{{ ($categories->currentPage() - 1) * $categories->perPage() + $index + 1 }}</td>
                                        <td class="fw-semibold text-secondary">{{ $cat->name }}</td>
                                        <td>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary">{{ $cat->products()->count() }} Item</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <button wire:click="edit({{ $cat->id }})" class="btn btn-sm btn-outline-primary btn-action" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button onclick="confirm('Apakah Anda yakin ingin menghapus kategori ini?') || event.stopImmediatePropagation()" wire:click="delete({{ $cat->id }})" class="btn btn-sm btn-outline-danger btn-action" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <p class="mb-0">Tidak ada kategori ditemukan.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($categories->hasPages())
                    <div class="card-footer bg-transparent py-3">
                        {{ $categories->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
