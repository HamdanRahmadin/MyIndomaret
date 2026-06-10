<div>
    <!-- Operational Metrics -->
    <div class="row g-4 mb-4">
        <!-- Total Produk -->
        <div class="col-12 col-md-4">
            <div class="card metric-card h-100 py-2" style="border-left: 4px solid var(--primary-color);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-uppercase text-muted small fw-bold">Total Produk</span>
                            <h2 class="fw-bold mt-2 mb-0" style="color: var(--primary-color);">{{ $totalProducts }}</h2>
                        </div>
                        <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-3" style="background-color: rgba(0, 75, 135, 0.1) !important;">
                            <i class="bi bi-box-seam fs-3"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-muted small"><a href="{{ route('admin.products') }}" class="text-decoration-none text-primary fw-medium">Kelola Produk &rarr;</a></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stok Kritis / Menipis -->
        <div class="col-12 col-md-4">
            <div class="card metric-card h-100 py-2" style="border-left: 4px solid var(--secondary-color);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-uppercase text-muted small fw-bold">Stok Kritis (< Stok Min)</span>
                            <h2 class="fw-bold mt-2 mb-0 text-danger">{{ $lowStockCount }}</h2>
                        </div>
                        <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-3" style="background-color: rgba(229, 26, 45, 0.1) !important;">
                            <i class="bi bi-exclamation-octagon fs-3"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-muted small"><a href="#low-stock-section" class="text-decoration-none text-danger fw-medium">Lihat Detail &rarr;</a></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Supplier -->
        <div class="col-12 col-md-4">
            <div class="card metric-card h-100 py-2" style="border-left: 4px solid var(--accent-color);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-uppercase text-muted small fw-bold">Total Supplier</span>
                            <h2 class="fw-bold mt-2 mb-0" style="color: #d99700;">{{ $totalSuppliers }}</h2>
                        </div>
                        <div class="bg-warning bg-opacity-10 p-3 rounded-3" style="background-color: rgba(255, 199, 44, 0.1) !important; color: #d99700;">
                            <i class="bi bi-truck fs-3"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <span class="text-muted small"><a href="{{ route('admin.suppliers') }}" class="text-decoration-none text-warning fw-medium" style="color: #d99700 !important;">Kelola Supplier &rarr;</a></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Action & Alert Section -->
    <div class="row g-4 mb-4">
        <!-- Quick Action Panel -->
        <div class="col-12 col-lg-4">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="bi bi-lightning-charge-fill text-primary" style="color: var(--primary-color) !important;"></i>
                    <h5 class="mb-0 fw-semibold">Aksi Cepat</h5>
                </div>
                <div class="card-body d-flex flex-column gap-3">
                    <a href="{{ route('admin.products') }}" class="btn btn-primary py-3 d-flex align-items-center justify-content-center gap-2 text-white">
                        <i class="bi bi-plus-circle-fill"></i> Tambah Produk Baru
                    </a>
                    <a href="{{ route('admin.restock') }}" class="btn btn-outline-primary py-3 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-cart-plus-fill"></i> Catat Barang Masuk (Restock)
                    </a>
                    <a href="{{ route('admin.opname') }}" class="btn btn-outline-secondary py-3 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-sliders2"></i> Penyesuaian Stok (Opname)
                    </a>
                </div>
            </div>
        </div>

        <!-- Low Stock Alerts -->
        <div id="low-stock-section" class="col-12 col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-bell-fill text-danger"></i>
                        <h5 class="mb-0 fw-semibold">Peringatan Stok Tipis</h5>
                    </div>
                    <span class="badge bg-danger">{{ $lowStockCount }} Produk</span>
                </div>
                <div class="card-body p-0">
                    @if($criticalProducts->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-check-circle text-success fs-1 mb-2"></i>
                            <p class="mb-0">Semua produk memiliki stok yang aman!</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-custom mb-0">
                                <thead>
                                    <tr>
                                        <th>Barcode/SKU</th>
                                        <th>Nama Produk</th>
                                        <th class="text-center">Stok Sistem</th>
                                        <th class="text-center">Stok Minimum</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($criticalProducts as $p)
                                        <tr>
                                            <td>
                                                <span class="font-monospace text-dark d-block fw-semibold">{{ $p->barcode ?: '-' }}</span>
                                                <span class="font-monospace text-muted small">{{ $p->sku }}</span>
                                            </td>
                                            <td class="fw-semibold text-secondary">{{ $p->name }}</td>
                                            <td class="text-center fw-bold text-danger">{{ $p->stok }}</td>
                                            <td class="text-center text-muted">{{ $p->stok_minimum }}</td>
                                            <td class="text-center">
                                                @if($p->stok == 0)
                                                    <span class="badge bg-danger">Habis</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">Kritis</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Audit Logs / Mutation Cards -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-primary" style="color: var(--primary-color) !important;"></i>
                <h5 class="mb-0 fw-semibold">Riwayat Aktivitas Stok Terbaru</h5>
            </div>
            <a href="{{ route('admin.mutasi') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
        </div>
        <div class="card-body p-0">
            @if($recentMutations->isEmpty())
                <div class="text-center py-5 text-muted">
                    <p class="mb-0">Belum ada aktivitas mutasi stok tercatat.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Produk</th>
                                <th>Stok Awal</th>
                                <th>Perubahan</th>
                                <th>Stok Akhir</th>
                                <th>Kejadian</th>
                                <th>Operator</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentMutations as $log)
                                <tr>
                                    <td class="text-muted">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <span class="fw-semibold text-secondary d-block">{{ $log->product->name }}</span>
                                        <span class="font-monospace text-muted small" style="font-size: 0.75rem;">{{ $log->product->sku }}</span>
                                    </td>
                                    <td>{{ $log->stok_awal }}</td>
                                    <td class="fw-bold {{ $log->jumlah_perubahan > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $log->jumlah_perubahan > 0 ? '+' : '' }}{{ $log->jumlah_perubahan }}
                                    </td>
                                    <td class="fw-semibold text-dark">{{ $log->stok_akhir }}</td>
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
                                    <td class="text-muted"><i class="bi bi-person me-1"></i>{{ $log->user->username }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
