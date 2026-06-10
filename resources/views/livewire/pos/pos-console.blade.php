<div x-data="{ 
    focusBarcode() { 
        let el = document.getElementById('barcode-input');
        if (el) el.focus();
    }
}" 
x-init="focusBarcode()" 
x-on:keydown.f9.window.prevent="focusBarcode()"
x-on:keydown.f2.window.prevent="document.getElementById('nominal-bayar-input')?.focus()"
x-on:keydown.f10.window.prevent="document.getElementById('checkout-btn')?.click()">

    @if(!$activeSession)
        <!-- Buka Shift Card -->
        <div class="row justify-content-center py-5">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card shadow-lg border-0 py-3">
                    <!-- Indomaret Brand Accent Stripe -->
                    <div class="d-flex rounded mb-4 overflow-hidden mx-4" style="height: 5px;">
                        <div class="bg-primary flex-grow-1" style="background-color: #004b87 !important;"></div>
                        <div class="bg-danger flex-grow-1" style="background-color: #e51a2d !important;"></div>
                        <div class="bg-warning flex-grow-1" style="background-color: #ffc72c !important;"></div>
                    </div>
                    <div class="card-body px-4 text-center">
                        <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle d-inline-flex mb-3" style="background-color: rgba(0, 75, 135, 0.1) !important;">
                            <i class="bi bi-cash-coin fs-1"></i>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">Buka Sesi Shift Kasir</h4>
                        <p class="text-muted small mb-4">Silakan masukkan nominal uang modal kembalian awal (Kas Awal) di laci uang Anda untuk memulai melayani pelanggan.</p>
                        
                        <form wire:submit.prevent="bukaShift">
                            <div class="mb-4 text-start">
                                <label for="kasAwal" class="form-label fw-semibold small text-secondary">Nominal Uang Modal (Kas Awal)</label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold">Rp</span>
                                    <input wire:model="kas_awal_input" type="number" min="0" step="1" class="form-control form-control-lg fw-bold" id="kasAwal" required placeholder="0">
                                </div>
                                @error('kas_awal_input')
                                    <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-3 fw-semibold fs-6">
                                <i class="bi bi-unlock-fill me-2"></i> Buka Shift Sekarang
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @else
        <!-- POS Workspace -->
        <div class="row g-4 pos-container">
            <!-- Left Side: Product Search, Catalog and Shortcuts -->
            <div class="col-12 col-lg-7 d-flex flex-column gap-3 pos-catalog-panel">
                <!-- Barcode & Search Controls -->
                <div class="card">
                    <div class="card-body">
                        <div class="row g-3">
                            <!-- Barcode Scanner Input -->
                            <div class="col-12 col-md-5">
                                <label for="barcode-input" class="form-label fw-semibold small text-secondary d-flex justify-content-between align-items-center mb-2">
                                    <span>Scan Barcode</span>
                                    <button type="button" onclick="document.getElementById('barcode-input')?.focus()" class="btn btn-link p-0 text-primary small text-decoration-none" style="font-size: 0.75rem;" title="Klik atau tekan F9 untuk fokus">
                                        <kbd class="bg-primary text-white shadow-sm px-1.5 py-0.5">F9</kbd> Fokus
                                    </button>
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
                                    <input wire:model.live="barcode_input" type="text" class="form-control fw-bold" id="barcode-input" placeholder="Scan barcode produk..." autofocus autocomplete="off">
                                    <button type="button" class="btn btn-primary" id="btn-scan-camera" title="Scan menggunakan kamera laptop">
                                        <i class="bi bi-camera-fill me-1"></i> Scan Kamera
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Product Text Live Search -->
                            <div class="col-12 col-md-7 position-relative">
                                <label for="search-input" class="form-label fw-semibold small text-secondary mb-2">Pencarian Nama Produk</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                                    <input wire:model.live.debounce.400ms="search_input" type="text" class="form-control" id="search-input" placeholder="Ketik nama produk..." autocomplete="off">
                                </div>
                                
                                <!-- Live Search Dropdown Result -->
                                @if(!empty($search_results))
                                    <div class="list-group position-absolute w-100 shadow-lg mt-1" style="z-index: 1000; left: 0;">
                                        @foreach($search_results as $prod)
                                            <button type="button" wire:click="selectProduct({{ $prod['id'] }})" onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-3">
                                                <div>
                                                    <strong class="text-dark">{{ $prod['name'] }}</strong>
                                                    <span class="text-muted small d-block">SKU: {{ $prod['sku'] }} | Barcode: {{ $prod['barcode'] ?: '-' }}</span>
                                                </div>
                                                <div class="text-end">
                                                    <span class="badge bg-primary rounded-pill mb-1">Rp {{ number_format($prod['harga_jual'], 0, ',', '.') }}</span>
                                                    <span class="text-muted d-block small">Stok: {{ $prod['stok'] }}</span>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Select Popular Products -->
                <div class="card border-0 shadow-sm flex-grow-1 d-flex flex-column">
                    <div class="card-header bg-transparent py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-grid-3x3-gap-fill text-primary"></i>
                            <span>Produk Cepat / Terpopuler</span>
                        </h6>
                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.7rem;">8 Produk Utama</span>
                    </div>
                    <div class="card-body overflow-y-auto flex-grow-1" style="max-height: 320px;">
                        <div class="row g-2">
                            @forelse($popularProducts as $prod)
                                <div class="col-6 col-sm-4 col-md-3">
                                    <button type="button" 
                                            wire:click="addToCart({{ $prod['id'] }})"
                                            onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)"
                                            class="btn btn-outline-light border text-start w-100 h-100 p-2 d-flex flex-column justify-content-between position-relative shadow-sm transition hover-shadow"
                                            style="border-radius: 12px; min-height: 90px; background-color: #fff; border-color: #e2e8f0 !important;"
                                            title="{{ $prod['name'] }}">
                                        <div>
                                            <span class="d-block fw-bold text-dark text-truncate small" style="max-width: 100%; font-size: 0.8rem;">{{ $prod['name'] }}</span>
                                            <span class="text-muted d-block" style="font-size: 0.7rem;">Stok: {{ $prod['stok'] }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-2 w-100">
                                            <span class="badge bg-primary-subtle text-primary font-monospace fw-bold px-1 py-0.5" style="font-size: 0.7rem;">Rp{{ number_format($prod['harga_jual'], 0, ',', '.') }}</span>
                                            <i class="bi bi-plus-circle-fill text-primary fs-6"></i>
                                        </div>
                                    </button>
                                </div>
                            @empty
                                <div class="col-12 text-center py-4 text-muted small">
                                    Tidak ada produk populer tersedia.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Receipt print trigger if print exists -->
                @if($printedTransaction)
                    <div class="alert alert-success border-0 rounded-3 d-flex align-items-center justify-content-between p-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-circle-fill fs-4 text-success"></i>
                            <div>
                                <strong class="d-block">Transaksi Berhasil!</strong>
                                <span class="small">No Invoice: {{ $printedTransaction->invoice_number }}</span>
                            </div>
                        </div>
                        <button type="button" wire:click="$set('showReceiptModal', true)" onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)" class="btn btn-success">
                            <i class="bi bi-printer-fill me-1"></i> Cetak Struk
                        </button>
                    </div>
                @endif

                <!-- Operational Info / Shift Control & Shortcuts Legend -->
                <div class="card mt-auto border-0 bg-light">
                    <div class="card-body py-3">
                        <div class="row align-items-center g-3">
                            <div class="col-12 col-md-6">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-circle" style="background-color: rgba(0, 75, 135, 0.1) !important;">
                                        <i class="bi bi-person-badge fs-5"></i>
                                    </div>
                                    <div>
                                        <span class="small text-secondary d-block" style="font-size: 0.75rem;">Kasir Aktif:</span>
                                        <strong class="text-dark">{{ auth()->user()->username }}</strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-6 text-md-end">
                                <button type="button" class="btn btn-danger btn-sm px-3 py-2" data-bs-toggle="modal" data-bs-target="#tutupShiftModal">
                                    <i class="bi bi-lock-fill me-1"></i> Tutup Shift (Selesai Kerja)
                                </button>
                            </div>
                        </div>
                        
                        <!-- Compact Shortcuts Row -->
                        <div class="border-top mt-3 pt-3 d-flex justify-content-between text-muted" style="font-size: 0.75rem; border-top-style: dashed !important;">
                            <span><button type="button" onclick="document.getElementById('barcode-input')?.focus()" class="btn btn-link p-0 text-muted small text-decoration-none" style="font-size: 0.75rem;"><kbd class="bg-white text-dark border px-1">F9</kbd> Fokus Scan</button></span>
                            <span><button type="button" onclick="document.getElementById('nominal-bayar-input')?.focus()" class="btn btn-link p-0 text-muted small text-decoration-none" style="font-size: 0.75rem;"><kbd class="bg-white text-dark border px-1">F2</kbd> Fokus Bayar</button></span>
                            <span><button type="button" onclick="document.getElementById('checkout-btn')?.click()" class="btn btn-link p-0 text-muted small text-decoration-none" style="font-size: 0.75rem;"><kbd class="bg-white text-dark border px-1">F10</kbd> Bayar</button></span>
                            <span><kbd class="bg-white text-dark border px-1">Enter</kbd> Masukkan</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Right Side: Stateful Shopping Cart and Checkout Form -->
            <div class="col-12 col-lg-5 pos-cart-panel p-0 d-flex flex-column">
                <div class="card h-100 border-0 rounded-0 d-flex flex-column">
                    <div class="card-header bg-transparent border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-semibold text-dark">Keranjang Belanja</h5>
                        <span class="badge bg-primary">{{ count($cart) }} Baris</span>
                    </div>
                    
                    <!-- Cart Items List -->
                    <div class="card-body p-0 flex-grow-1 overflow-y-auto">
                        @if(empty($cart))
                            <div class="h-100 d-flex flex-column align-items-center justify-content-center text-muted p-4" style="min-height: 250px;">
                                <i class="bi bi-cart3 fs-1 mb-2 text-muted opacity-50"></i>
                                <p class="mb-0 small text-center">Keranjang kosong. Scan barcode atau cari produk untuk memulai transaksi.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-custom mb-0 align-middle">
                                    <thead>
                                        <tr>
                                            <th>Nama Item</th>
                                            <th class="text-center" style="width: 130px;">Jumlah</th>
                                            <th class="text-end" style="width: 110px;">Subtotal</th>
                                            <th class="text-center" style="width: 50px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($cart as $item)
                                            <tr>
                                                <td>
                                                    <span class="fw-semibold text-dark d-block text-truncate" style="max-width: 140px;" title="{{ $item['name'] }}">{{ $item['name'] }}</span>
                                                    <span class="text-muted small font-monospace" style="font-size: 0.7rem;">Rp {{ number_format($item['price'], 0, ',', '.') }}</span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="input-group input-group-sm" style="max-width: 110px; margin: 0 auto;">
                                                        <button class="btn btn-outline-secondary px-2" type="button" wire:click="updateQty({{ $item['product_id'] }}, {{ $item['qty'] - 1 }})" onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)">-</button>
                                                        <input type="number" class="form-control text-center px-1 fw-bold" value="{{ $item['qty'] }}" wire:change="updateQty({{ $item['product_id'] }}, $event.target.value)" onchange="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)">
                                                        <button class="btn btn-outline-secondary px-2" type="button" wire:click="updateQty({{ $item['product_id'] }}, {{ $item['qty'] + 1 }})" onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)">+</button>
                                                    </div>
                                                </td>
                                                <td class="text-end fw-semibold text-secondary">
                                                    Rp {{ number_format($item['price'] * $item['qty'], 0, ',', '.') }}
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" wire:click="removeFromCart({{ $item['product_id'] }})" onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)" class="btn btn-sm btn-link text-danger p-0" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
 
                    <!-- Cart Billing and Checkout -->
                    <div class="card-footer bg-light border-top p-4 mt-auto">
                        <!-- Subtotal -->
                        <div class="d-flex justify-content-between mb-2 text-secondary">
                            <span>Subtotal:</span>
                            <span class="fw-semibold">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
 
                        <!-- Diskon Row -->
                        <div class="row g-2 mb-3 align-items-center">
                            <div class="col-4">
                                <span class="text-secondary small fw-semibold">Diskon Global:</span>
                            </div>
                            <div class="col-4">
                                <select wire:model.live="diskon_tipe" class="form-select form-select-sm text-secondary">
                                    <option value="nominal">Rupiah (Rp)</option>
                                    <option value="persen">Persen (%)</option>
                                </select>
                            </div>
                            <div class="col-4">
                                <input wire:model.live="diskon_input" type="number" min="0" class="form-control form-control-sm fw-bold text-end" placeholder="0">
                            </div>
                        </div>
 
                        <!-- Payment Method selection -->
                        <div class="row g-2 mb-3 align-items-center">
                            <div class="col-4">
                                <span class="text-secondary small fw-semibold">Metode Bayar:</span>
                            </div>
                            <div class="col-8">
                                <select wire:model.live="metode_pembayaran" class="form-select text-dark font-monospace fw-bold">
                                    <option value="tunai">TUNAI</option>
                                    <option value="qris">QRIS (GoPay/OVO/ShopeePay)</option>
                                    <option value="transfer">TRANSFER BANK</option>
                                </select>
                            </div>
                        </div>
 
                        <!-- Total Bayar -->
                        <div class="d-flex justify-content-between mb-3 border-top pt-2" style="border-color: rgba(0,0,0,0.05) !important;">
                            <span class="h5 fw-bold text-dark">Total Tagihan:</span>
                            <span class="h4 fw-bold text-primary">Rp {{ number_format($total_bayar, 0, ',', '.') }}</span>
                        </div>
 
                        <!-- Cash Received Input (Only if Tunai) -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="nominal-bayar-input" class="form-label fw-semibold small text-secondary mb-0">Uang Diterima (Nominal Bayar)</label>
                                <button type="button" onclick="document.getElementById('nominal-bayar-input')?.focus()" class="btn btn-link p-0 text-primary small text-decoration-none" style="font-size: 0.75rem;" title="Klik atau tekan F2 untuk fokus">
                                    <kbd class="bg-primary text-white shadow-sm px-1.5 py-0.5">F2</kbd> Fokus
                                </button>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text fw-bold">Rp</span>
                                <input wire:model.live="nominal_bayar" type="number" class="form-control form-control-lg fw-bold text-end font-monospace" id="nominal-bayar-input" {{ $metode_pembayaran !== 'tunai' ? 'disabled' : '' }}>
                            </div>
                        </div>

                        <!-- Kembalian -->
                        @if($metode_pembayaran === 'tunai')
                            <div class="d-flex justify-content-between mb-4 p-3 bg-white rounded-3 border">
                                <span class="fw-semibold text-secondary">Uang Kembalian:</span>
                                <span class="fw-bold fs-5 text-success">Rp {{ number_format($kembalian, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <!-- Submit Checkout Button -->
                        <button type="button" wire:click="checkout" id="checkout-btn" class="btn btn-primary w-100 py-3 fw-bold fs-5" {{ count($cart) === 0 || $nominal_bayar < $total_bayar ? 'disabled' : '' }}>
                            <i class="bi bi-check-circle-fill me-1"></i> Selesaikan Transaksi <span style="font-size: 0.8rem; font-weight: normal;">(F10)</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tutup Shift Modal Confirmation -->
        <div class="modal fade" id="tutupShiftModal" tabindex="-1" aria-labelledby="tutupShiftModalLabel" aria-hidden="true" wire:ignore.self>
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-semibold" id="tutupShiftModalLabel">Verifikasi & Tutup Sesi Shift</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form wire:submit.prevent="tutupShift" onsubmit="bootstrap.Modal.getInstance(document.getElementById('tutupShiftModal')).hide();">
                        <div class="modal-body">
                            <p class="text-muted small">Sebelum menutup shift, Anda wajib menghitung fisik uang tunai di laci cash drawer Anda dan menginputkannya di bawah ini.</p>
                            
                            <div class="mb-3">
                                <label for="kasAkhir" class="form-label fw-semibold small text-secondary">Total Uang Fisik Akhir di Laci</label>
                                <div class="input-group">
                                    <span class="input-group-text fw-bold">Rp</span>
                                    <input wire:model="kas_akhir_input" type="number" min="0" step="1" class="form-control form-control-lg fw-bold text-end" id="kasAkhir" required placeholder="0">
                                </div>
                                @error('kas_akhir_input')
                                    <span class="text-danger small mt-1 d-block">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-danger">Tutup Shift & Kunci</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Thermal Receipt Print Modal Overlay -->
        @if($showReceiptModal && $printedTransaction)
            <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5); z-index: 1050;">
                <div class="modal-dialog" style="max-width: 400px; margin-top: 50px;">
                    <div class="modal-content">
                        <div class="modal-header no-print">
                            <h5 class="modal-title fw-semibold">Struk Belanja</h5>
                            <button type="button" wire:click="closeReceiptModal" onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)" class="btn-close" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4 bg-white">
                            <!-- Thermal Print Wrapper -->
                            <div class="print-receipt-modal mx-auto" style="width: 80mm; font-family: 'Courier New', Courier, monospace; font-size: 12px; color: #000; line-height: 1.3;">
                                <div class="text-center mb-3">
                                    <h5 class="fw-bold mb-0">MY INDOMARET</h5>
                                    <span class="small d-block">Minimarket Operasional Mandiri</span>
                                    <span class="small d-block">Telp: 081234567890</span>
                                    <span class="d-block" style="border-bottom: 1px dashed #000; margin: 8px 0;"></span>
                                </div>

                                <div class="mb-2">
                                    <span class="d-block">Invoice: {{ $printedTransaction->invoice_number }}</span>
                                    <span class="d-block">Tanggal: {{ $printedTransaction->created_at->format('d/m/Y H:i:s') }}</span>
                                    <span class="d-block">Kasir : {{ $printedTransaction->user->username }}</span>
                                    <span class="d-block" style="border-bottom: 1px dashed #000; margin: 8px 0;"></span>
                                </div>

                                <div class="mb-3">
                                    @foreach($printedTransaction->items as $ti)
                                        <div class="d-flex justify-content-between">
                                            <span style="max-width: 180px; display: inline-block;">{{ $ti->product->name }}</span>
                                            <span>{{ $ti->quantity }} x Rp{{ number_format($ti->harga_jual_snapshot, 0, '', '') }}</span>
                                        </div>
                                        <div class="text-end mb-1">
                                            <span>Rp{{ number_format($ti->subtotal, 0, '', '') }}</span>
                                        </div>
                                    @endforeach
                                    <span class="d-block" style="border-bottom: 1px dashed #000; margin: 8px 0;"></span>
                                </div>

                                <div class="mb-3 text-end" style="padding-left: 50px;">
                                    <div class="d-flex justify-content-between">
                                        <span>Subtotal:</span>
                                        <span>Rp{{ number_format($printedTransaction->subtotal, 0, '', '') }}</span>
                                    </div>
                                    @if($printedTransaction->diskon > 0)
                                        <div class="d-flex justify-content-between text-danger">
                                            <span>Diskon:</span>
                                            <span>-Rp{{ number_format($printedTransaction->diskon, 0, '', '') }}</span>
                                        </div>
                                    @endif
                                    <div class="d-flex justify-content-between fw-bold">
                                        <span>TOTAL:</span>
                                        <span>Rp{{ number_format($printedTransaction->total_bayar, 0, '', '') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                                        <span>Bayar ({{ strtoupper($printedTransaction->metode_pembayaran) }}):</span>
                                        <span>Rp{{ number_format($printedTransaction->nominal_bayar, 0, '', '') }}</span>
                                    </div>
                                    @if($printedTransaction->metode_pembayaran === 'tunai')
                                        <div class="d-flex justify-content-between text-muted" style="font-size: 11px;">
                                            <span>Kembalian:</span>
                                            <span>Rp{{ number_format($printedTransaction->kembalian, 0, '', '') }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="text-center mt-4">
                                    <span class="d-block">*** TERIMA KASIH ***</span>
                                    <span class="small d-block">Barang yang sudah dibeli</span>
                                    <span class="small d-block">tidak dapat ditukar/dikembalikan</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer no-print">
                            <button type="button" wire:click="closeReceiptModal" onclick="setTimeout(() => document.getElementById('barcode-input')?.focus(), 150)" class="btn btn-outline-secondary">Tutup</button>
                            <button type="button" onclick="window.print()" class="btn btn-primary">
                                <i class="bi bi-printer"></i> Print Struk (Thermal)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

    <!-- Modal Scan Kamera -->
    <div class="modal fade" id="cameraScanModal" tabindex="-1" aria-labelledby="cameraScanModalLabel" aria-hidden="true" wire:ignore>
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg">
                <div class="modal-header bg-primary text-white" style="background-color: #004b87 !important;">
                    <h5 class="modal-title fw-semibold" id="cameraScanModalLabel">
                        <i class="bi bi-camera-fill me-2"></i> Scan Barcode Kamera
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close" id="btn-close-scanner-modal" style="filter: invert(1) grayscale(100%) brightness(200%);"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <p class="text-muted small">Posisikan barcode produk secara horizontal di depan garis laser merah.</p>
                    
                    <!-- Camera Viewport Box -->
                    <div id="interactive" class="viewport rounded-3 border bg-light overflow-hidden position-relative mx-auto mb-3" style="width: 100%; max-width: 460px; aspect-ratio: 4/3;">
                        <div id="reader" style="width: 100%; height: 100%;"></div>
                        <!-- Glowing Red Laser Line -->
                        <div class="laser-line" style="position: absolute; top: 50%; left: 5%; right: 5%; height: 2px; background-color: #ff2a2a; box-shadow: 0 0 8px #ff2a2a; z-index: 10; pointer-events: none; animation: laser-anim 2s infinite ease-in-out;"></div>
                    </div>

                    <!-- Scanner Status Message -->
                    <div id="scanner-message" class="alert alert-secondary py-2 mb-0 small">
                        <i class="bi bi-info-circle-fill me-1"></i> Kamera sedang diinisialisasi...
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <span class="text-muted small"><kbd class="bg-light text-dark shadow-sm px-2 py-1">Esc</kbd> untuk Batal</span>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scanner Laser Styling -->
    <style>
        @keyframes laser-anim {
            0% { top: 25%; opacity: 0.4; }
            50% { top: 75%; opacity: 1; }
            100% { top: 25%; opacity: 0.4; }
        }
    </style>

    <!-- html5-qrcode Library -->
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript" wire:ignore></script>

    <!-- Barcode Scanning Javascript Logic -->
    <script wire:ignore>
        document.addEventListener('DOMContentLoaded', () => {
            let html5QrcodeScanner = null;
            const scannerElementId = "reader";
            const modalEl = document.getElementById('cameraScanModal');
            const bsModal = new bootstrap.Modal(modalEl);
            const scanBtn = document.getElementById('btn-scan-camera');
            const scannerMessage = document.getElementById('scanner-message');
            let lastScannedCode = '';
            let lastScanTime = 0;

            // Web Audio API beep sound generator
            function playBeep() {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(1300, ctx.currentTime); // 1300Hz sharp scan tone
                    
                    gain.gain.setValueAtTime(0.2, ctx.currentTime); // volume
                    gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.15); // fade out in 0.15s
                    
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    
                    osc.start();
                    osc.stop(ctx.currentTime + 0.15);
                } catch (e) {
                    console.warn("AudioContext failed to play beep:", e);
                }
            }

            // Initialize scanner on modal open
            modalEl.addEventListener('shown.bs.modal', function () {
                scannerMessage.className = "alert alert-secondary py-2 mb-0 small text-start";
                scannerMessage.innerHTML = `<i class="bi bi-info-circle-fill me-1"></i> Mengakses kamera...`;
                
                // Check if the library is loaded
                if (typeof Html5Qrcode === 'undefined') {
                    scannerMessage.className = "alert alert-danger py-2 mb-0 small text-start";
                    scannerMessage.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> Library <code>html5-qrcode</code> gagal dimuat.<br>Pastikan komputer terhubung ke internet (karena memuat CDN unpkg.com) atau simpan script tersebut secara lokal di folder public.`;
                    return;
                }

                // Initialize Html5Qrcode
                html5QrcodeScanner = new Html5Qrcode(scannerElementId, false);
                
                const config = { 
                    fps: {{ \App\Models\Setting::get('scanner_fps', 20) }}, // Dynamic frame rate
                    qrbox: (width, height) => {
                        // Wide and thin scanning box optimized for 1D Barcodes (enlarged dynamically)
                        return { 
                            width: Math.min(width * 0.9, {{ \App\Models\Setting::get('scanner_box_width', 400) }}), 
                            height: Math.min(height * 0.55, {{ \App\Models\Setting::get('scanner_box_height', 200) }}) 
                        };
                    },
                    aspectRatio: 1.333333,
                    formatsToSupport: [ 
                        Html5QrcodeSupportedFormats.EAN_13,
                        Html5QrcodeSupportedFormats.EAN_8,
                        Html5QrcodeSupportedFormats.CODE_128,
                        Html5QrcodeSupportedFormats.UPC_A,
                        Html5QrcodeSupportedFormats.UPC_E
                    ]
                };

                html5QrcodeScanner.start(
                    { facingMode: "environment" }, 
                    config,
                    (decodedText, decodedResult) => {
                        const now = Date.now();
                        if (decodedText === lastScannedCode && (now - lastScanTime < {{ \App\Models\Setting::get('scanner_cooldown', 3000) }})) {
                            return; 
                        }
                        
                        lastScannedCode = decodedText;
                        lastScanTime = now;

                        // Beep!
                        @if(\App\Models\Setting::get('scanner_beep', true))
                        playBeep();
                        @endif

                        scannerMessage.className = "alert alert-success py-2 mb-0 small text-start";
                        scannerMessage.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> Barcode Terdeteksi: <strong>${decodedText}</strong>`;
                        
                        // Send to Livewire
                        @this.addToCartByBarcode(decodedText);
                        
                        // Close scanner & modal
                        setTimeout(() => {
                            bsModal.hide();
                        }, 500);
                    },
                    (errorMessage) => {
                        // silent fails
                    }
                ).then(() => {
                    scannerMessage.className = "alert alert-info py-2 mb-0 small text-start";
                    scannerMessage.innerHTML = `<i class="bi bi-camera-video me-1"></i> Scanner Aktif. Sejajarkan barcode dengan garis laser merah.`;
                }).catch(err => {
                    console.error("Camera access error:", err);
                    let errMsg = err;
                    
                    // Check if it's an insecure context issue
                    if (window.location.protocol !== 'https:' && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
                        errMsg = `Browser memblokir kamera karena koneksi HTTP tidak aman (Insecure Context).<br><br>` +
                                 `<strong>Solusi 1:</strong> Akses aplikasi melalui <code>http://localhost:8000</code> setelah menjalankan perintah <code>php artisan serve</code>.<br><br>` +
                                 `<strong>Solusi 2:</strong> Aktifkan fitur SSL di Laragon agar domain lokal Anda menggunakan HTTPS (<code>https://${window.location.hostname}</code>).<br><br>` +
                                 `<strong>Solusi 3:</strong> Di Google Chrome/Edge, buka <code>chrome://flags/#unsafely-treat-insecure-origin-as-secure</code>, tambahkan <code>${window.location.origin}</code> ke daftar input, ubah status menjadi <strong>Enabled</strong>, lalu restart browser.`;
                    } else if (err.name === 'NotAllowedError' || err === 'NotAllowedError: Permission denied') {
                        errMsg = `Izin akses kamera ditolak oleh browser. Silakan izinkan akses kamera pada ikon gembok/pengaturan di sebelah kiri URL browser Anda.`;
                    } else if (err.name === 'NotFoundError' || err === 'NotFoundError: Requested device not found') {
                        errMsg = `Perangkat kamera tidak ditemukan. Pastikan kamera internal atau webcam eksternal telah terhubung dan aktif.`;
                    } else if (err.name === 'NotReadableError') {
                        errMsg = `Kamera sedang digunakan oleh aplikasi lain (seperti Zoom, Google Meet, dll). Harap tutup aplikasi tersebut dan coba lagi.`;
                    }
                    
                    scannerMessage.className = "alert alert-danger py-2 mb-0 small text-start";
                    scannerMessage.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> Gagal mengakses kamera: ${errMsg}`;
                });
            });

            // Stop scanner on modal hide
            modalEl.addEventListener('hidden.bs.modal', function () {
                if (html5QrcodeScanner) {
                    html5QrcodeScanner.stop().then(() => {
                        html5QrcodeScanner = null;
                    }).catch(err => {
                        console.error("Error stopping scanner:", err);
                    });
                }
            });

            // Bind Scan Camera button click
            if (scanBtn) {
                scanBtn.addEventListener('click', () => {
                    bsModal.show();
                });
            }

            // Livewire Event Handlers for UI toasts/messages
            Livewire.on('scanner-success', (message) => {
                console.log("Scanner success:", message);
            });

            Livewire.on('scanner-error', (message) => {
                alert(message);
            });

            // Global keyboard shortcuts (F9, F2, F10)
            if (!window.posShortcutsInitialized) {
                window.posShortcutsInitialized = true;
                window.addEventListener('keydown', (e) => {
                    // F9 - Focus Barcode Input
                    if (e.key === 'F9') {
                        e.preventDefault();
                        const el = document.getElementById('barcode-input');
                        if (el) {
                            el.focus();
                            el.select();
                        }
                    }
                    // F2 - Focus Nominal Bayar Input
                    if (e.key === 'F2') {
                        e.preventDefault();
                        const el = document.getElementById('nominal-bayar-input');
                        if (el && !el.disabled) {
                            el.focus();
                            el.select();
                        }
                    }
                    // F10 - Trigger Checkout
                    if (e.key === 'F10') {
                        e.preventDefault();
                        const el = document.getElementById('checkout-btn');
                        if (el && !el.disabled) {
                            el.click();
                        }
                    }
                });
            }
        });
    </script>

    <style>
        .btn-outline-light:hover {
            background-color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
            color: #fff !important;
        }
        .btn-outline-light:hover .text-dark,
        .btn-outline-light:hover .text-muted {
            color: #fff !important;
        }
        .btn-outline-light:hover .badge {
            background-color: rgba(255, 255, 255, 0.2) !important;
            color: #fff !important;
        }
        .btn-outline-light:hover i {
            color: #fff !important;
        }
    </style>
</div>
