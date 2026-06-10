<div>
    @include('components.flash-alerts')
    <!-- Filter Card (no-print) -->
    <div class="card mb-4 no-print">
        <div class="card-header">
            <h5 class="mb-0 fw-semibold">Filter Laporan Penjualan</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <!-- Start Date -->
                <div class="col-12 col-md-3">
                    <label for="repStart" class="form-label fw-semibold small text-secondary">Tanggal Mulai</label>
                    <input wire:model.live="startDate" type="date" class="form-control" id="repStart">
                </div>

                <!-- End Date -->
                <div class="col-12 col-md-3">
                    <label for="repEnd" class="form-label fw-semibold small text-secondary">Tanggal Akhir</label>
                    <input wire:model.live="endDate" type="date" class="form-control" id="repEnd">
                </div>

                <!-- Cashier selection -->
                <div class="col-12 col-md-2">
                    <label for="repCashier" class="form-label fw-semibold small text-secondary">Petugas Kasir</label>
                    <select wire:model.live="filterCashier" class="form-select text-secondary small" id="repCashier">
                        <option value="">Semua Kasir</option>
                        @foreach($cashiers as $kas)
                            <option value="{{ $kas->id }}">{{ $kas->username }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Payment Selection -->
                <div class="col-12 col-md-2">
                    <label for="repPayment" class="form-label fw-semibold small text-secondary">Metode Bayar</label>
                    <select wire:model.live="filterPayment" class="form-select text-secondary small" id="repPayment">
                        <option value="">Semua Metode</option>
                        <option value="tunai">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="col-12 col-md-2 d-flex align-items-end gap-2">
                    <button type="button" wire:click="resetFilters" class="btn btn-outline-secondary flex-grow-1 py-2" title="Reset">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                    <button onclick="window.print()" type="button" class="btn btn-primary flex-grow-1 py-2">
                        <i class="bi bi-printer-fill me-1"></i> Cetak
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Aggregate Financial Summary boxes -->
    <div class="row g-4 mb-4">
        <!-- Revenue Summary -->
        <div class="col-12 col-md-6">
            <div class="card py-3" style="border-top: 4px solid var(--primary-color);">
                <div class="card-body text-center">
                    <span class="text-uppercase text-muted small fw-bold">Total Pendapatan (Omset)</span>
                    <h2 class="fw-bold mt-2 mb-0 text-primary">
                        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                    </h2>
                    <span class="text-muted small mt-2 d-block">Jumlah nominal bersih diterima dari pelanggan</span>
                </div>
            </div>
        </div>

        <!-- Profit Summary -->
        <div class="col-12 col-md-6">
            <div class="card py-3" style="border-top: 4px solid #198754;">
                <div class="card-body text-center">
                    <span class="text-uppercase text-muted small fw-bold">Total Estimasi Laba Kotor</span>
                    <h2 class="fw-bold mt-2 mb-0 text-success">
                        Rp {{ number_format($totalProfit, 0, ',', '.') }}
                    </h2>
                    <span class="text-muted small mt-2 d-block">Berdasarkan selisih harga jual dan modal dasar HPP</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Table Detail -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-semibold">Detail Transaksi Penjualan</h5>
            <span class="badge bg-secondary">{{ $transactions->total() }} Transaksi</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>No Invoice</th>
                            <th>Tanggal / Waktu</th>
                            <th>Petugas Kasir</th>
                            <th>Pembayaran</th>
                            <th class="text-end">Total Belanja</th>
                            <th class="text-end">Estimasi Laba Kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td>
                                    <span class="font-monospace fw-bold text-dark d-block">{{ $tx->invoice_number }}</span>
                                    <span class="text-muted small font-monospace" style="font-size: 0.75rem;">ID: #{{ $tx->id }}</span>
                                </td>
                                <td class="text-muted small">{{ $tx->created_at->format('d/m/Y H:i:s') }}</td>
                                <td><i class="bi bi-person me-1"></i>{{ $tx->user->username }}</td>
                                <td>
                                    @php
                                        $payBadge = match($tx->metode_pembayaran) {
                                            'tunai' => 'bg-success bg-opacity-10 text-success',
                                            'qris' => 'bg-primary bg-opacity-10 text-primary',
                                            'transfer' => 'bg-info bg-opacity-10 text-info',
                                            default => 'bg-secondary'
                                        };
                                    @endphp
                                    <span class="badge {{ $payBadge }}">{{ strtoupper($tx->metode_pembayaran) }}</span>
                                </td>
                                <td class="text-end fw-semibold text-dark">Rp {{ number_format($tx->total_bayar, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-success">
                                    Rp {{ number_format($tx->profit, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <p class="mb-0">Tidak ada data transaksi ditemukan untuk filter tanggal tersebut.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
