<div>
    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0 fw-semibold">Filter Kartu Mutasi Stok</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <!-- Product Filter -->
                <div class="col-12 col-md-3">
                    <label for="fProduct" class="form-label fw-semibold small text-secondary">Produk</label>
                    <select wire:model.live="filterProduct" class="form-select text-secondary small" id="fProduct">
                        <option value="">Semua Produk</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Type Filter -->
                <div class="col-12 col-md-3">
                    <label for="fType" class="form-label fw-semibold small text-secondary">Tipe Kejadian</label>
                    <select wire:model.live="filterType" class="form-select text-secondary small" id="fType">
                        <option value="">Semua Kejadian</option>
                        <option value="barang_masuk">Barang Masuk / Restock</option>
                        <option value="penjualan">Penjualan POS</option>
                        <option value="retur_baik">Retur (Bagus)</option>
                        <option value="retur_rusak">Retur (Rusak)</option>
                        <option value="stock_opname">Stock Opname</option>
                    </select>
                </div>

                <!-- Start Date -->
                <div class="col-12 col-sm-3 col-md-2">
                    <label for="fStart" class="form-label fw-semibold small text-secondary">Tanggal Mulai</label>
                    <input wire:model.live="startDate" type="date" class="form-control text-secondary small" id="fStart">
                </div>

                <!-- End Date -->
                <div class="col-12 col-sm-3 col-md-2">
                    <label for="fEnd" class="form-label fw-semibold small text-secondary">Tanggal Akhir</label>
                    <input wire:model.live="endDate" type="date" class="form-control text-secondary small" id="fEnd">
                </div>

                <!-- Reset button -->
                <div class="col-12 col-sm-6 col-md-2 d-flex align-items-end">
                    <button type="button" wire:click="resetFilters" class="btn btn-outline-secondary w-100 py-2">
                        <i class="bi bi-arrow-clockwise me-1"></i> Reset Filter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-semibold">Log Audit Mutasi</h5>
            <span class="badge bg-secondary">{{ $logs->total() }} Log Tercatat</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Waktu & Tanggal</th>
                            <th>Produk (SKU)</th>
                            <th class="text-center">Stok Awal</th>
                            <th class="text-center">Perubahan</th>
                            <th class="text-center">Stok Akhir</th>
                            <th>Kejadian</th>
                            <th>Referensi ID</th>
                            <th>Petugas (Operator)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="text-muted">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    <span class="fw-semibold text-secondary d-block">{{ $log->product->name }}</span>
                                    <span class="font-monospace text-muted small" style="font-size: 0.75rem;">{{ $log->product->sku }}</span>
                                </td>
                                <td class="text-center">{{ $log->stok_awal }}</td>
                                <td class="text-center fw-bold {{ $log->jumlah_perubahan > 0 ? 'text-success' : ($log->jumlah_perubahan < 0 ? 'text-danger' : 'text-muted') }}">
                                    {{ $log->jumlah_perubahan > 0 ? '+' : '' }}{{ $log->jumlah_perubahan }}
                                </td>
                                <td class="text-center fw-semibold text-dark">{{ $log->stok_akhir }}</td>
                                <td>
                                    @php
                                        $badgeClass = match($log->tipe_kejadian) {
                                            'barang_masuk' => 'bg-success bg-opacity-10 text-success',
                                            'penjualan' => 'bg-primary bg-opacity-10 text-primary',
                                            'retur_baik' => 'bg-info bg-opacity-10 text-info',
                                            'retur_rusak' => 'bg-danger bg-opacity-10 text-danger',
                                            'stock_opname' => 'bg-warning bg-opacity-10 text-warning text-dark',
                                            default => 'bg-secondary bg-opacity-10 text-secondary'
                                        };
                                        $label = match($log->tipe_kejadian) {
                                            'barang_masuk' => 'Barang Masuk',
                                            'penjualan' => 'Penjualan POS',
                                            'retur_baik' => 'Retur (Bagus)',
                                            'retur_rusak' => 'Retur (Rusak)',
                                            'stock_opname' => 'Stock Opname',
                                            default => $log->tipe_kejadian
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ $label }}</span>
                                </td>
                                <td>
                                    @if($log->referensi_id)
                                        <span class="font-monospace text-muted">#{{ $log->referensi_id }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-muted">
                                    <i class="bi bi-person me-1"></i>{{ $log->user->username }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    <p class="mb-0">Tidak ada riwayat mutasi stok ditemukan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($logs->hasPages())
            <div class="card-footer bg-transparent py-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
