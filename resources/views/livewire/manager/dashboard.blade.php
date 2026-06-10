<div>
    <!-- Dashboard Stats Widgets -->
    <div class="row g-4 mb-4">
        <!-- Pendapatan (Revenue) -->
        <div class="col-12 col-md-3">
            <div class="card metric-card h-100 py-2" style="border-left: 4px solid var(--primary-color);">
                <div class="card-body">
                    <span class="text-uppercase text-muted small fw-bold">Total Pendapatan</span>
                    <h3 class="fw-bold mt-2 mb-0" style="color: var(--primary-color);">
                        Rp {{ number_format($totalRevenue, 0, ',', '.') }}
                    </h3>
                    <div class="mt-3">
                        <span class="text-muted small">Omset kotor toko</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Laba Kotor (Gross Profit) -->
        <div class="col-12 col-md-3">
            <div class="card metric-card h-100 py-2" style="border-left: 4px solid #198754;">
                <div class="card-body">
                    <span class="text-uppercase text-muted small fw-bold">Laba Kotor (Gross Profit)</span>
                    <h3 class="fw-bold mt-2 mb-0 text-success">
                        Rp {{ number_format($grossProfit, 0, ',', '.') }}
                    </h3>
                    <div class="mt-3">
                        <span class="text-muted small">Berdasarkan HPP snapshot</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Margin Laba (Profit Margin) -->
        <div class="col-12 col-md-3">
            <div class="card metric-card h-100 py-2" style="border-left: 4px solid #0dcaf0;">
                <div class="card-body">
                    <span class="text-uppercase text-muted small fw-bold">Margin Laba Kotor</span>
                    <h3 class="fw-bold mt-2 mb-0" style="color: #0aa2c0;">
                        {{ number_format($profitMargin, 2, ',', '.') }}%
                    </h3>
                    <div class="mt-3">
                        <span class="text-muted small">Rasio efisiensi harga jual</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Transaksi Count -->
        <div class="col-12 col-md-3">
            <div class="card metric-card h-100 py-2" style="border-left: 4px solid var(--accent-color);">
                <div class="card-body">
                    <span class="text-uppercase text-muted small fw-bold">Total Transaksi</span>
                    <h3 class="fw-bold mt-2 mb-0" style="color: #d99700;">
                        {{ $totalTransactions }}
                    </h3>
                    <div class="mt-3">
                        <span class="text-muted small">Jumlah struk tercetak</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts & Trends Section -->
    <div class="row g-4 mb-4">
        <!-- SVG Sales Trend Chart (Last 7 Days) -->
        <div class="col-12 col-lg-8">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0 fw-semibold">Tren Penjualan 7 Hari Terakhir</h5>
                </div>
                <div class="card-body">
                    @php
                        $maxSales = max($formattedTrend) ?: 10000;
                    @endphp
                    <!-- Simple Interactive SVG Bar Chart -->
                    <div class="d-flex flex-column h-100" style="min-height: 250px;">
                        <div class="d-flex justify-content-between align-items-end flex-grow-1 border-bottom pb-2" style="height: 200px;">
                            @foreach($formattedTrend as $date => $val)
                                @php
                                    $heightPercent = ($val / $maxSales) * 85;
                                    $dayName = \Carbon\Carbon::parse($date)->isoFormat('dd');
                                @endphp
                                <div class="d-flex flex-column align-items-center justify-content-end flex-grow-1" style="height: 100%;">
                                    <div class="text-muted font-monospace small mb-1" style="font-size: 0.7rem;">
                                        {{ $val > 0 ? 'Rp' . number_format($val/1000, 0) . 'k' : '' }}
                                    </div>
                                    <div class="w-50 rounded-top" style="height: {{ max(5, $heightPercent) }}%; background-color: var(--primary-color); opacity: 0.85; min-width: 20px; transition: height 0.5s ease;" title="Rp{{ number_format($val, 0, ',', '.') }}"></div>
                                    <div class="fw-bold mt-2 text-secondary" style="font-size: 0.8rem;">{{ $dayName }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Selling Products -->
        <div class="col-12 col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0 fw-semibold">Produk Paling Laris</h5>
                </div>
                <div class="card-body">
                    @if($topProducts->isEmpty())
                        <div class="text-center py-5 text-muted">
                            <p class="mb-0">Belum ada transaksi penjualan tercatat.</p>
                        </div>
                    @else
                        @php
                            $maxQty = $topProducts->first()->total_qty ?: 1;
                        @endphp
                        <div class="d-flex flex-column gap-3">
                            @foreach($topProducts as $item)
                                @php
                                    $pct = ($item->total_qty / $maxQty) * 100;
                                @endphp
                                <div>
                                    <div class="d-flex justify-content-between mb-1 small">
                                        <span class="fw-semibold text-secondary">{{ $item->product->name }}</span>
                                        <span class="fw-bold text-dark">{{ $item->total_qty }} Qty</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar rounded" role="progressbar" style="width: {{ $pct }}%; background-color: var(--primary-color);" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Alerts for Manager -->
    @if($lowStockCount > 0)
        <div class="alert alert-danger border-0 rounded-3 d-flex align-items-center justify-content-between p-4 mb-0">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-danger"></i>
                <div>
                    <h5 class="alert-heading fw-bold mb-1">Peringatan: Stok Produk Kritis!</h5>
                    <p class="mb-0 small text-secondary">Terdapat <strong>{{ $lowStockCount }} produk</strong> dengan jumlah stok sama atau di bawah batas stok minimum. Silakan instruksikan Admin untuk restock.</p>
                </div>
            </div>
            <a href="{{ route('manager.mutasi') }}" class="btn btn-danger btn-sm px-3 py-2">Periksa Mutasi Stok</a>
        </div>
    @endif
</div>
