<div>
    @include('components.flash-alerts')
    <div class="row g-4">
        <!-- Form input (Add / Edit) -->
        <div class="col-12 col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-semibold">{{ $isEditMode ? 'Edit Supplier' : 'Tambah Supplier' }}</h5>
                </div>
                <div class="card-body">
                    <form wire:submit.prevent="save">
                        <!-- Nama Supplier -->
                        <div class="mb-3">
                            <label for="supplierName" class="form-label fw-semibold small text-secondary">Nama Supplier</label>
                            <input wire:model="name" type="text" class="form-control @error('name') is-invalid @enderror" id="supplierName" placeholder="Masukkan nama supplier" required>
                            @error('name')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Kontak Person -->
                        <div class="mb-3">
                            <label for="kontakPerson" class="form-label fw-semibold small text-secondary">Kontak Person</label>
                            <input wire:model="kontak_person" type="text" class="form-control @error('kontak_person') is-invalid @enderror" id="kontakPerson" placeholder="Nama kontak sales / admin">
                            @error('kontak_person')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Telepon -->
                        <div class="mb-3">
                            <label for="telepon" class="form-label fw-semibold small text-secondary">No. Telepon</label>
                            <input wire:model="telepon" type="text" class="form-control @error('telepon') is-invalid @enderror" id="telepon" placeholder="Nomor telepon aktif (misal: 08123456)">
                            @error('telepon')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Alamat -->
                        <div class="mb-3">
                            <label for="alamat" class="form-label fw-semibold small text-secondary">Alamat</label>
                            <textarea wire:model="alamat" class="form-control @error('alamat') is-invalid @enderror" id="alamat" rows="3" placeholder="Alamat kantor / gudang supplier"></textarea>
                            @error('alamat')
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
                    <h5 class="mb-0 fw-semibold">Daftar Supplier</h5>
                    <div style="max-width: 250px;">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input wire:model.live="search" type="text" class="form-control border-start-0" placeholder="Cari supplier...">
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Supplier</th>
                                    <th>Kontak Person</th>
                                    <th>Telepon</th>
                                    <th>Alamat</th>
                                    <th style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($suppliers as $sup)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold text-secondary d-block">{{ $sup->name }}</span>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary" style="font-size: 0.7rem;">{{ $sup->products()->count() }} Produk Di-supply</span>
                                        </td>
                                        <td>{{ $sup->kontak_person ?: '-' }}</td>
                                        <td>{{ $sup->telepon ?: '-' }}</td>
                                        <td class="small text-truncate" style="max-width: 180px;" title="{{ $sup->alamat }}">{{ $sup->alamat ?: '-' }}</td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <button wire:click="edit({{ $sup->id }})" class="btn btn-sm btn-outline-primary btn-action" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button onclick="confirm('Apakah Anda yakin ingin menghapus supplier ini?') || event.stopImmediatePropagation()" wire:click="delete({{ $sup->id }})" class="btn btn-sm btn-outline-danger btn-action" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <p class="mb-0">Tidak ada supplier ditemukan.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($suppliers->hasPages())
                    <div class="card-footer bg-transparent py-3">
                        {{ $suppliers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
