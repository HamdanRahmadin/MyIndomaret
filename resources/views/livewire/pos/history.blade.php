<div class="row g-4">
    <!-- Shift Sesi Card -->
    <div class="col-12 col-md-5">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0 fw-semibold">Riwayat Sesi Shift Anda</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Buka / Tutup</th>
                                <th class="text-end">Kas Awal</th>
                                <th class="text-end">Kas Akhir</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sessions as $sess)
                                <tr>
                                    <td>
                                        <span class="fw-semibold text-secondary d-block" style="font-size: 0.85rem;">{{ $sess->waktu_buka }}</span>
                                        <span class="text-muted small d-block" style="font-size: 0.75rem;">{{ $sess->waktu_tutup ?: 'Sedang aktif' }}</span>
                                    </td>
                                    <td class="text-end">Rp {{ number_format($sess->kas_awal, 0, ',', '.') }}</td>
                                    <td class="text-end">
                                        {{ $sess->kas_akhir ? 'Rp ' . number_format($sess->kas_akhir, 0, ',', '.') : '-' }}
                                    </td>
                                    <td class="text-center">
                                        @if($sess->status === 'open')
                                            <span class="badge bg-success">Aktif</span>
                                        @else
                                            <span class="badge bg-secondary">Tutup</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">Belum ada riwayat shift.</td>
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

    <!-- Recent Transactions Card -->
    <div class="col-12 col-md-7">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0 fw-semibold">Transaksi Terakhir Anda</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>No Invoice</th>
                                <th>Waktu</th>
                                <th class="text-end">Total Belanja</th>
                                <th>Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($transactions as $tx)
                                <tr>
                                    <td>
                                        <span class="font-monospace fw-bold text-dark d-block">{{ $tx->invoice_number }}</span>
                                    </td>
                                    <td class="text-muted small">{{ $tx->created_at->format('d/m/Y H:i') }}</td>
                                    <td class="text-end fw-semibold text-primary">Rp {{ number_format($tx->total_bayar, 0, ',', '.') }}</td>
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
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted">Belum ada transaksi diproses.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if($transactions->hasPages())
                <div class="card-footer bg-transparent py-3">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
