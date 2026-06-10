<div>
    @include('components.flash-alerts')
    <div class="row g-4">
        <!-- Form input (Add / Edit) -->
        <div class="col-12 col-md-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0 fw-semibold">{{ $isEditMode ? 'Edit Pengguna' : 'Tambah Pengguna Baru' }}</h5>
                </div>
                <div class="card-body">
                    <form wire:submit.prevent="save">

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="userEmail" class="form-label fw-semibold small text-secondary">Alamat Email</label>
                            <input wire:model="email" type="email" class="form-control @error('email') is-invalid @enderror" id="userEmail" placeholder="nama@indomaret.test" required>
                            @error('email')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Username -->
                        <div class="mb-3">
                            <label for="userUsername" class="form-label fw-semibold small text-secondary">Username</label>
                            <input wire:model="username" type="text" class="form-control @error('username') is-invalid @enderror" id="userUsername" placeholder="username" required>
                            @error('username')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <label for="userPassword" class="form-label fw-semibold small text-secondary">
                                Password {{ $isEditMode ? '(Kosongkan jika tidak diubah)' : '' }}
                            </label>
                            <input wire:model="password" type="password" class="form-control @error('password') is-invalid @enderror" id="userPassword" placeholder="••••••••" {{ $isEditMode ? '' : 'required' }}>
                            @error('password')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Role -->
                        <div class="mb-3">
                            <label for="userRole" class="form-label fw-semibold small text-secondary">Wewenang / Hak Akses</label>
                            <select wire:model="role" class="form-select @error('role') is-invalid @enderror" id="userRole" required>
                                <option value="admin">Admin Gudang</option>
                                <option value="kasir">Kasir</option>
                                <option value="manager">Owner</option>
                            </select>
                            @error('role')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Status -->
                        <div class="mb-3">
                            <label for="userStatus" class="form-label fw-semibold small text-secondary">Status Akun</label>
                            <select wire:model="status" class="form-select @error('status') is-invalid @enderror" id="userStatus" required>
                                <option value="active">Aktif</option>
                                <option value="inactive">Nonaktif</option>
                            </select>
                            @error('status')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-save me-1"></i> Simpan
                            </button>
                            @if($isEditMode || !empty($username))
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
                    <h5 class="mb-0 fw-semibold">Daftar Pengguna</h5>
                    <div style="max-width: 250px;">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input wire:model="search" type="text" class="form-control border-start-0" placeholder="Cari username/email...">
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>Role</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $u)
                                    <tr>
                                        <td>
                                            @php
                                                $roleBadge = match($u->role) {
                                                    'admin' => 'bg-info bg-opacity-10 text-info',
                                                    'kasir' => 'bg-success bg-opacity-10 text-success',
                                                    'manager' => 'bg-warning bg-opacity-10 text-warning text-dark',
                                                    default => 'bg-secondary'
                                                };
                                                $roleLabel = match($u->role) {
                                                    'admin' => 'Admin Gudang',
                                                    'kasir' => 'Kasir',
                                                    'manager' => 'Owner',
                                                    default => $u->role
                                                };
                                            @endphp
                                            <span class="badge {{ $roleBadge }}">{{ $roleLabel }}</span>
                                        </td>
                                        <td class="font-monospace fw-bold text-dark">
                                            {{ $u->username }}
                                            @if($u->id === auth()->id())
                                                <span class="badge bg-primary bg-opacity-10 text-primary ms-1" style="font-size: 0.65rem;">Anda</span>
                                            @endif
                                        </td>
                                        <td>{{ $u->email }}</td>
                                        <td>
                                            @if($u->status === 'active')
                                                <span class="badge bg-success">Aktif</span>
                                            @else
                                                <span class="badge bg-danger">Nonaktif</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <button wire:click="edit({{ $u->id }})" class="btn btn-sm btn-outline-primary btn-action" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                @if($u->id !== auth()->id())
                                                    <button onclick="confirm('Apakah Anda yakin ingin menghapus user ini?') || event.stopImmediatePropagation()" wire:click="delete({{ $u->id }})" class="btn btn-sm btn-outline-danger btn-action" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <p class="mb-0">Tidak ada user ditemukan.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($users->hasPages())
                    <div class="card-footer bg-transparent py-3">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
