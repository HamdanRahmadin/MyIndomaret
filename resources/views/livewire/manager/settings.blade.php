<div>
    @include('components.flash-alerts')
    <div class="row g-4">
        <!-- Main Form Column -->
        <div class="col-12 col-xl-8">
            <form wire:submit.prevent="save">
                <!-- Scanner Settings Card -->
                <div class="card shadow-sm mb-4 border-0">
                    <div class="card-header bg-transparent py-3 border-bottom d-flex align-items-center gap-2">
                        <div class="bg-primary bg-opacity-10 text-primary p-2 rounded-3" style="background-color: rgba(0, 75, 135, 0.1) !important;">
                            <i class="bi bi-camera-fill fs-5 lh-1"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Pengaturan Barcode Scanner (Kamera)</h5>
                            <span class="text-muted small">Konfigurasi perilaku pembaca barcode dari kamera laptop kasir.</span>
                        </div>
                    </div>
                    
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <!-- Box Width -->
                            <div class="col-12 col-md-6">
                                <label for="scanner_box_width" class="form-label fw-semibold text-secondary small">Lebar Kotak Scan (Pixel)</label>
                                <div class="input-group">
                                    <input wire:model="scanner_box_width" type="number" id="scanner_box_width" min="100" max="800" class="form-control @error('scanner_box_width') is-invalid @enderror" placeholder="400">
                                    <span class="input-group-text">px</span>
                                </div>
                                <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">Rentang ideal: 300px s/d 600px. Kotak yang lebih lebar memudahkan sejajarnya barcode.</span>
                                @error('scanner_box_width')
                                    <div class="invalid-feedback d-block mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Box Height -->
                            <div class="col-12 col-md-6">
                                <label for="scanner_box_height" class="form-label fw-semibold text-secondary small">Tinggi Kotak Scan (Pixel)</label>
                                <div class="input-group">
                                    <input wire:model="scanner_box_height" type="number" id="scanner_box_height" min="50" max="600" class="form-control @error('scanner_box_height') is-invalid @enderror" placeholder="200">
                                    <span class="input-group-text">px</span>
                                </div>
                                <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">Rentang ideal: 150px s/d 300px. Rekomendasi tinggi tipis untuk barcode 1D.</span>
                                @error('scanner_box_height')
                                    <div class="invalid-feedback d-block mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- FPS -->
                            <div class="col-12 col-md-6 mt-4">
                                <label for="scanner_fps" class="form-label fw-semibold text-secondary small">Kecepatan Frame (FPS)</label>
                                <div class="input-group">
                                    <input wire:model="scanner_fps" type="number" id="scanner_fps" min="1" max="60" class="form-control @error('scanner_fps') is-invalid @enderror" placeholder="20">
                                    <span class="input-group-text">fps</span>
                                </div>
                                <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">Makin tinggi FPS makin responsif, namun membutuhkan performa CPU laptop yang lebih tinggi.</span>
                                @error('scanner_fps')
                                    <div class="invalid-feedback d-block mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Cooldown -->
                            <div class="col-12 col-md-6 mt-4">
                                <label for="scanner_cooldown" class="form-label fw-semibold text-secondary small">Jeda Scan Ulang Barang Sama (Milidetik)</label>
                                <div class="input-group">
                                    <input wire:model="scanner_cooldown" type="number" id="scanner_cooldown" min="0" max="10000" class="form-control @error('scanner_cooldown') is-invalid @enderror" placeholder="3000">
                                    <span class="input-group-text">ms</span>
                                </div>
                                <span class="text-muted small d-block mt-1" style="font-size: 0.75rem;">Waktu tunggu sebelum mendeteksi kembali barcode yang sama (1 detik = 1000 ms).</span>
                                @error('scanner_cooldown')
                                    <div class="invalid-feedback d-block mt-1 small">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Audio Beep -->
                            <div class="col-12 mt-4 pt-3 border-top">
                                <div class="form-check form-switch py-1">
                                    <input wire:model="scanner_beep" class="form-check-input" type="checkbox" role="switch" id="scanner_beep">
                                    <label class="form-check-label fw-bold text-dark" for="scanner_beep">Bunyi Bip Saat Terscan</label>
                                </div>
                                <span class="text-muted small d-block ms-5 mt-1" style="font-size: 0.75rem; margin-left: 2.5rem !important;">Mainkan efek suara bip tajam ("tit") secara instan ketika barcode produk berhasil dikenali.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Auth & Login Settings Card -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-transparent py-3 border-bottom d-flex align-items-center gap-2">
                        <div class="bg-danger bg-opacity-10 text-danger p-2 rounded-3" style="background-color: rgba(229, 26, 45, 0.1) !important;">
                            <i class="bi bi-shield-lock-fill fs-5 lh-1"></i>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold text-dark">Keamanan & Otentikasi Login</h5>
                            <span class="text-muted small">Aturan keamanan untuk proses masuk akun kasir dan operasional.</span>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <div class="form-check form-switch py-1">
                            <input wire:model="allow_username_login" class="form-check-input" type="checkbox" role="switch" id="allow_username_login">
                            <label class="form-check-label fw-bold text-dark" for="allow_username_login">Izinkan Login Menggunakan Username</label>
                        </div>
                        <span class="text-muted small d-block mt-1" style="font-size: 0.75rem; margin-left: 2.5rem !important;">Bila diaktifkan, pengguna dapat masuk menggunakan Username (contoh: <code>kasir1</code>) disamping alamat Email lengkap mereka.</span>
                    </div>
                </div>

                <!-- Submit Button Area -->
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="submit" class="btn btn-primary py-3 px-4 fw-semibold shadow-sm d-flex align-items-center gap-2">
                        <i class="bi bi-save2-fill"></i> Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>

        <!-- Sidebar Info Column -->
        <div class="col-12 col-xl-4">
            <div class="card border-0 bg-primary text-white mb-4 p-2" style="background-color: #004b87 !important;">
                <div class="card-body">
                    <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle text-warning"></i> Panduan Konfigurasi
                    </h5>
                    <p class="small mb-3" style="line-height: 1.6;">Gunakan pengaturan ini untuk menyeimbangkan performa scanner dengan kualitas deteksi barcode dari kamera laptop Anda:</p>
                    <ul class="small ps-3 mb-0" style="line-height: 1.7;">
                        <li><strong>Kotak Lebih Besar</strong>: Memudahkan memposisikan barcode, tapi meningkatkan pemrosesan gambar.</li>
                        <li><strong>Jeda Scan Ulang (Cooldown)</strong>: Mencegah barang ter-scan ganda secara tidak sengaja.</li>
                        <li><strong>Bunyi Bip</strong>: Memerlukan izin Web Audio API di browser agar berbunyi.</li>
                    </ul>
                </div>
            </div>

            <!-- Accent Banner -->
            <div class="card border-0 overflow-hidden shadow-sm" style="height: 10px;">
                <div class="d-flex h-100">
                    <div style="background-color: #004b87; flex-grow: 1;"></div>
                    <div style="background-color: #e51a2d; flex-grow: 1;"></div>
                    <div style="background-color: #ffc72c; flex-grow: 1;"></div>
                </div>
            </div>
        </div>
    </div>
</div>
