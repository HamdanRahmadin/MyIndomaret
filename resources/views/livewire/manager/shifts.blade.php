<div>
    <!-- Filter Card (no-print) -->
    <div class="card mb-4 no-print">
        <div class="card-header">
            <h5 class="mb-0 fw-semibold">Filter Laporan Shift Kasir</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <!-- Start Date -->
                <div class="col-12 col-md-4">
                    <label for="repStart" class="form-label fw-semibold small text-secondary">Tanggal Mulai</label>
                    <input wire:model.live="startDate" type="date" class="form-control" id="repStart">
                </div>

                <!-- End Date -->
                <div class="col-12 col-md-4">
                    <label for="repEnd" class="form-label fw-semibold small text-secondary">Tanggal Akhir</label>
                    <input wire:model.live="endDate" type="date" class="form-control" id="repEnd">
                </div>

                <!-- Cashier selection -->
                <div class="col-12 col-md-3">
                    <label for="repCashier" class="form-label fw-semibold small text-secondary">Petugas Kasir</label>
                    <select wire:model.live="filterCashier" class="form-select text-secondary small" id="repCashier">
                        <option value="">Semua Kasir</option>
                        @foreach($cashiers as $kas)
                            <option value="{{ $kas->id }}">{{ $kas->username }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Reset Button -->
                <div class="col-12 col-md-1 d-flex align-items-end">
                    <button type="button" wire:click="resetFilters" class="btn btn-outline-secondary w-100 py-2" title="Reset Filters">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Table Detail -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-semibold">Detail Sesi Shift Kasir</h5>
            <span class="badge bg-secondary">{{ $sessions->total() }} Sesi Shift</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-custom mb-0">
                    <thead>
                        <tr>
                            <th>Petugas Kasir</th>
                            <th>Waktu Buka / Tutup</th>
                            <th class="text-end">Kas Awal</th>
                            <th class="text-end">Total Jual (Sistem)</th>
                            <th class="text-end">Kas Akhir (Fisik)</th>
                            <th class="text-end">Selisih</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sessions as $sess)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center text-primary" style="width: 32px; height: 32px;">
                                            <i class="bi bi-person-fill"></i>
                                        </div>
                                        <div>
                                            <span class="fw-bold text-dark d-block">{{ $sess->user->username }}</span>
                                            <span class="text-muted small d-block" style="font-size: 0.75rem;">{{ $sess->user->email }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-semibold text-secondary d-block" style="font-size: 0.85rem;">
                                        <i class="bi bi-box-arrow-in-right text-success me-1"></i> Buka: {{ \Carbon\Carbon::parse($sess->waktu_buka)->format('d/m/Y H:i') }}
                                    </span>
                                    @if($sess->waktu_tutup)
                                        <span class="text-muted small d-block" style="font-size: 0.8rem;">
                                            <i class="bi bi-box-arrow-left text-danger me-1"></i> Tutup: {{ \Carbon\Carbon::parse($sess->waktu_tutup)->format('d/m/Y H:i') }}
                                        </span>
                                    @else
                                        <span class="text-warning small d-block" style="font-size: 0.8rem;">
                                            <i class="bi bi-clock-history me-1"></i> Sedang Berlangsung
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold">Rp {{ number_format($sess->kas_awal, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-secondary">
                                    {{ $sess->status === 'closed' ? 'Rp ' . number_format($sess->total_penjualan_sistem, 0, ',', '.') : '-' }}
                                </td>
                                <td class="text-end fw-semibold text-dark">
                                    {{ $sess->kas_akhir ? 'Rp ' . number_format($sess->kas_akhir, 0, ',', '.') : '-' }}
                                </td>
                                <td class="text-end fw-bold">
                                    @if($sess->status === 'open')
                                        <span class="text-muted">-</span>
                                    @else
                                        @if($sess->selisih == 0)
                                            <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Pas</span>
                                        @elseif($sess->selisih > 0)
                                            <span class="text-info"><i class="bi bi-plus-circle-fill me-1"></i>+Rp {{ number_format($sess->selisih, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-danger"><i class="bi bi-dash-circle-fill me-1"></i>-Rp {{ number_format(abs($sess->selisih), 0, ',', '.') }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($sess->status === 'open')
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill">Aktif (Buka)</span>
                                    @else
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary px-3 py-2 rounded-pill">Selesai (Tutup)</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <p class="mb-0">Tidak ada data sesi shift kasir ditemukan.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($sessions->hasPages())
            <div class="card-footer bg-transparent py-3">
                {{ $sessions->links() }}
            </div>
        @endif
    </div>
</div>
