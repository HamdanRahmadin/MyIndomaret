<div>
    @include('components.flash-alerts')
    <div class="row g-4">
        <!-- Left Panel: Form Info and Input Item -->
        <div class="col-12 col-md-5">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0 fw-semibold">Informasi Restock</h5>
                </div>
                <div class="card-body">
                    <!-- Invoice Number -->
                    <div class="mb-3">
                        <label for="invNumber" class="form-label fw-semibold small text-secondary">Nomor Invoice Supplier</label>
                        <input wire:model.live="invoice_number" type="text" class="form-control @error('invoice_number') is-invalid @enderror" id="invNumber" placeholder="Contoh: INV/INDO/2026/012" required>
                        @error('invoice_number')
                            <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Supplier Selection -->
                    <div class="mb-3">
                        <label for="supplierSelect" class="form-label fw-semibold small text-secondary">Pilih Supplier</label>
                        <select wire:model.live="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" id="supplierSelect" required>
                            <option value="0">-- Pilih Supplier --</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                        @error('supplier_id')
                            <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            @if($supplier_id > 0)
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0 fw-semibold">Input Barang Masuk</h5>
                    </div>
                    <div class="card-body">
                        <!-- Product Selection -->
                        <div class="mb-3">
                            <label for="prodSelect" class="form-label fw-semibold small text-secondary">Pilih Produk</label>
                            <select wire:model.live="selected_product_id" class="form-select @error('selected_product_id') is-invalid @enderror" id="prodSelect">
                                <option value="0">-- Pilih Produk dari Supplier --</option>
                                @foreach($products as $p)
                                    <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }}, Stok: {{ $p->stok }})</option>
                                @endforeach
                            </select>
                            @error('selected_product_id')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <!-- Quantity -->
                            <div class="col-6 mb-3">
                                <label for="prodQty" class="form-label fw-semibold small text-secondary">Quantity (Jumlah)</label>
                                <input wire:model="qty" type="number" min="1" class="form-control @error('qty') is-invalid @enderror" id="prodQty">
                                @error('qty')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Harga Beli Aktual -->
                            <div class="col-6 mb-3">
                                <label for="prodPrice" class="form-label fw-semibold small text-secondary">Harga Beli Aktual (HPP)</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input wire:model="price" type="number" min="0" step="0.01" class="form-control @error('price') is-invalid @enderror" id="prodPrice">
                                </div>
                                @error('price')
                                    <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <button type="button" wire:click="addItem" class="btn btn-outline-primary w-100 py-2">
                            <i class="bi bi-plus-circle me-1"></i> Tambahkan Barang ke Daftar
                        </button>
                    </div>
                </div>
            @else
                <div class="alert alert-warning border-0 rounded-3 text-center py-4">
                    <i class="bi bi-exclamation-triangle-fill fs-3 d-block mb-2 text-warning"></i>
                    <span>Silakan pilih **Supplier** terlebih dahulu untuk memuat produk yang disuplai.</span>
                </div>
            @endif
        </div>

        <!-- Right Panel: List items added -->
        <div class="col-12 col-md-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">Daftar Barang yang Diterima</h5>
                    <span class="badge bg-primary">{{ count($items) }} Produk</span>
                </div>
                <div class="card-body p-0 d-flex flex-column justify-content-between">
                    <div>
                        <div class="table-responsive">
                            <table class="table table-custom mb-0">
                                <thead>
                                    <tr>
                                        <th>Nama Produk (SKU)</th>
                                        <th class="text-center" style="width: 100px;">Qty</th>
                                        <th class="text-end" style="width: 150px;">Harga Satuan</th>
                                        <th class="text-end" style="width: 150px;">Subtotal</th>
                                        <th class="text-center" style="width: 80px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($items as $index => $item)
                                        <tr>
                                            <td>
                                                <span class="fw-semibold text-secondary d-block">{{ $item['name'] }}</span>
                                                <span class="font-monospace text-muted small" style="font-size: 0.75rem;">{{ $item['sku'] }}</span>
                                            </td>
                                            <td class="text-center fw-bold">{{ $item['quantity'] }}</td>
                                            <td class="text-end">Rp {{ number_format($item['harga_beli_actual'] ?? $item['harga_beli_aktual'], 0, ',', '.') }}</td>
                                            <td class="text-end fw-semibold text-primary">Rp {{ number_format($item['quantity'] * ($item['harga_beli_actual'] ?? $item['harga_beli_aktual']), 0, ',', '.') }}</td>
                                            <td class="text-center">
                                                <button type="button" wire:click="removeItem({{ $index }})" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-x"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <p class="mb-0">Belum ada barang dimasukkan ke daftar.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Checkout Box -->
                    <div class="p-4 border-top bg-light mt-auto">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-semibold text-secondary">Estimasi Total Harga Pembelian:</span>
                            <h3 class="fw-bold mb-0 text-primary">Rp {{ number_format($this->calculateTotal(), 0, ',', '.') }}</h3>
                        </div>
                        
                        <button type="button" wire:click="submit" class="btn btn-primary w-100 py-3 fw-bold" {{ count($items) == 0 || empty($invoice_number) ? 'disabled' : '' }}>
                            <i class="bi bi-check-circle-fill me-1"></i> Simpan Restock & Tambahkan Stok
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
