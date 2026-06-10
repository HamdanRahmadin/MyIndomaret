<div class="row justify-content-center">
    @include('components.flash-alerts')
    <div class="col-12 col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 fw-semibold">Form Penyesuaian Stok (Stock Opname)</h5>
            </div>
            <div class="card-body">
                <form wire:submit.prevent="submit">
                    <!-- Product Select -->
                    <div class="mb-3">
                        <label for="opProduct" class="form-label fw-semibold small text-secondary">Pilih Produk</label>
                        <select wire:model.live="product_id" class="form-select @error('product_id') is-invalid @enderror" id="opProduct" required>
                            <option value="0">-- Pilih Produk --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (SKU: {{ $p->sku }})</option>
                            @endforeach
                        </select>
                        @error('product_id')
                            <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                        @enderror
                    </div>

                    @if($product_id > 0)
                        <!-- Stock display row -->
                        <div class="row g-3 mb-3">
                            <div class="col-4 text-center">
                                <div class="p-3 bg-light rounded-3">
                                    <span class="text-muted small d-block">Stok Sistem</span>
                                    <h4 class="fw-bold mb-0 text-dark">{{ $stok_sistem }}</h4>
                                </div>
                            </div>
                            <div class="col-4 text-center">
                                <div class="p-3 bg-light rounded-3">
                                    <span class="text-muted small d-block">Stok Fisik</span>
                                    <h4 class="fw-bold mb-0 text-primary">{{ $stok_fisik }}</h4>
                                </div>
                            </div>
                            <div class="col-4 text-center">
                                <div class="p-3 rounded-3 {{ $selisih == 0 ? 'bg-light' : ($selisih > 0 ? 'bg-success bg-opacity-10 text-success' : 'bg-danger bg-opacity-10 text-danger') }}">
                                    <span class="text-muted small d-block">Selisih</span>
                                    <h4 class="fw-bold mb-0">
                                        {{ $selisih > 0 ? '+' : '' }}{{ $selisih }}
                                    </h4>
                                </div>
                            </div>
                        </div>

                        <!-- Edit Stock Fisik input -->
                        <div class="mb-3">
                            <label for="opStokFisik" class="form-label fw-semibold small text-secondary">Masukkan Stok Fisik Aktual</label>
                            <input wire:model.live="stok_fisik" type="number" class="form-control @error('stok_fisik') is-invalid @enderror" id="opStokFisik" min="0" required>
                            @error('stok_fisik')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Reason -->
                        <div class="mb-4">
                            <label for="opReason" class="form-label fw-semibold small text-secondary">Alasan Penyesuaian (Opname)</label>
                            <textarea wire:model="alasan" class="form-control @error('alasan') is-invalid @enderror" id="opReason" rows="3" placeholder="Wajib diisi! Contoh: Ditemukan 2 botol bocor / Selisih hitung shift malam" required></textarea>
                            @error('alasan')
                                <div class="invalid-feedback mt-1 small">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold">
                            <i class="bi bi-sliders2 me-1"></i> Simpan Penyesuaian Stok
                        </button>
                    @else
                        <div class="alert alert-warning border-0 rounded-3 text-center py-4 my-2">
                            <i class="bi bi-info-circle-fill fs-3 d-block mb-2 text-warning"></i>
                            <span>Silakan pilih produk terlebih dahulu untuk melihat informasi stok.</span>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>
