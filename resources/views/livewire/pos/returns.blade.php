<div>
    @include('components.flash-alerts')
    <!-- Invoice Search Card -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0 fw-semibold">Cari Invoice Penjualan</h5>
        </div>
        <div class="card-body">
            <form wire:submit.prevent="searchInvoice">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input wire:model="invoice_search" type="text" class="form-control border-start-0" placeholder="Masukkan nomor invoice (misal: INV-20260607-0001)" required>
                    <button type="submit" class="btn btn-primary px-4">Cari & Muat Item</button>
                </div>
            </form>
        </div>
    </div>

    @if($transaction)
        <!-- Split View: Returns workspace -->
        <div class="row g-4">
            <!-- Left Side: Form select item -->
            <div class="col-12 col-md-5">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-semibold">Pilih Item Retur</h5>
                    </div>
                    <div class="card-body">
                        <!-- Invoice Info Details -->
                        <div class="alert alert-secondary border-0 p-3 mb-3">
                            <span class="d-block small text-muted">Nomor Invoice: <strong class="text-dark">{{ $transaction->invoice_number }}</strong></span>
                            <span class="d-block small text-muted">Tanggal Belanja: <strong class="text-dark">{{ $transaction->created_at->format('d/m/Y H:i') }}</strong></span>
                            <span class="d-block small text-muted">Total Pembayaran: <strong class="text-dark">Rp {{ number_format($transaction->total_bayar, 0, ',', '.') }}</strong></span>
                        </div>

                        <!-- Item Select Dropdown -->
                        <div class="mb-3">
                            <label for="retItem" class="form-label fw-semibold small text-secondary">Pilih Barang yang Diretur</label>
                            <select wire:model.live="selected_item_id" class="form-select @error('selected_item_id') is-invalid @enderror" id="retItem" required>
                                <option value="0">-- Pilih Barang --</option>
                                @foreach($transaction->items as $ti)
                                    <option value="{{ $ti->id }}">{{ $ti->product->name }} (Qty Beli: {{ $ti->quantity }})</option>
                                @endforeach
                            </select>
                            @error('selected_item_id')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Quantity and Condition row -->
                        <div class="row g-3 mb-3">
                            <!-- Quantity retur -->
                            <div class="col-6">
                                <label for="retQty" class="form-label fw-semibold small text-secondary">Qty Retur</label>
                                <input wire:model="return_qty" type="number" min="1" class="form-control @error('return_qty') is-invalid @enderror" id="retQty" required>
                                @error('return_qty')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Kondisi Barang -->
                            <div class="col-6">
                                <label for="retCondition" class="form-label fw-semibold small text-secondary">Kondisi Barang</label>
                                <select wire:model="kondisi_barang" class="form-select @error('kondisi_barang') is-invalid @enderror" id="retCondition" required>
                                    <option value="bagus">Bagus (Kembali ke Stok)</option>
                                    <option value="rusak">Rusak (Dibuang / Kerugian)</option>
                                </select>
                                @error('kondisi_barang')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <button type="button" wire:click="addItem" class="btn btn-outline-primary w-100 py-2 mb-3">
                            <i class="bi bi-plus-circle me-1"></i> Tambahkan ke Daftar Retur
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Side: Returns List and save checkout -->
            <div class="col-12 col-md-7">
                <div class="card h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 fw-semibold">Daftar Barang Diretur</h5>
                            <span class="badge bg-primary">{{ count($return_items) }} Item</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom mb-0">
                                    <thead>
                                        <tr>
                                            <th>Nama Produk (SKU)</th>
                                            <th class="text-center" style="width: 100px;">Qty Retur</th>
                                            <th>Kondisi</th>
                                            <th class="text-end" style="width: 130px;">Refund Satuan</th>
                                            <th class="text-end" style="width: 130px;">Total Refund</th>
                                            <th class="text-center" style="width: 80px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($return_items as $index => $rItem)
                                            <tr>
                                                <td>
                                                    <span class="fw-semibold text-secondary d-block">{{ $rItem['name'] }}</span>
                                                    <span class="font-monospace text-muted small" style="font-size: 0.75rem;">{{ $rItem['sku'] }}</span>
                                                </td>
                                                <td class="text-center fw-bold">{{ $rItem['qty'] }}</td>
                                                <td>
                                                    @if($rItem['kondisi'] === 'bagus')
                                                        <span class="badge bg-success">Kembali Ke Stok</span>
                                                    @else
                                                        <span class="badge bg-danger">Rusak / Dibuang</span>
                                                    @endif
                                                </td>
                                                <td class="text-end text-muted">Rp {{ number_format($rItem['price'], 0, ',', '.') }}</td>
                                                <td class="text-end fw-semibold text-primary">Rp {{ number_format($rItem['qty'] * $rItem['price'], 0, ',', '.') }}</td>
                                                <td class="text-center">
                                                    <button type="button" wire:click="removeItem({{ $index }})" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-x"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-5 text-muted">
                                                    <p class="mb-0">Belum ada item ditambahkan ke daftar retur.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Checkout Return Box -->
                    <div class="p-4 border-top bg-light mt-auto">
                        <!-- Alasan retur input -->
                        <div class="mb-3">
                            <label for="retReason" class="form-label fw-semibold small text-secondary">Alasan Retur (Wajib)</label>
                            <textarea wire:model.live="alasan" class="form-control @error('alasan') is-invalid @enderror" id="retReason" rows="2" placeholder="Masukkan alasan retur lengkap. Contoh: Pembeli salah ukuran / barang cacat produksi" required></textarea>
                            @error('alasan')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-semibold text-secondary">Total Refund Pelanggan:</span>
                            <h3 class="fw-bold mb-0 text-primary">Rp {{ number_format($this->calculateTotalRefund(), 0, ',', '.') }}</h3>
                        </div>

                        <button type="button" wire:click="submit" class="btn btn-primary w-100 py-3 fw-bold" {{ count($return_items) == 0 || empty($alasan) ? 'disabled' : '' }}>
                            <i class="bi bi-check-circle-fill me-1"></i> Proses & Selesaikan Retur
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- Search Prompt -->
        <div class="alert alert-warning border-0 rounded-3 text-center py-5">
            <i class="bi bi-shop fs-1 text-warning d-block mb-3"></i>
            <h5>Silakan masukkan nomor invoice pada kolom pencarian di atas untuk memuat daftar barang transaksi.</h5>
        </div>
    @endif
</div>
