<div class="glass-card">
    <!-- Indomaret Brand Accent Stripe -->
    <div class="d-flex rounded mb-4 overflow-hidden" style="height: 6px;">
        <div class="bg-primary flex-grow-1" style="background-color: #004b87 !important;"></div>
        <div class="bg-danger flex-grow-1" style="background-color: #e51a2d !important;"></div>
        <div class="bg-warning flex-grow-1" style="background-color: #ffc72c !important;"></div>
    </div>

    <div class="brand-logo">
        <h1 class="d-flex align-items-center justify-content-center gap-2">
            <i class="bi bi-shop text-primary" style="color: #004b87 !important;"></i>
            <span><span style="color: #e51a2d;">My</span> Indomaret</span>
        </h1>
        <p>Sistem Manajemen Operasional Terintegrasi</p>
    </div>

    @if (session()->has('error'))
        <div class="alert alert-danger border-0 rounded-3 d-flex align-items-center gap-2 py-3" role="alert" style="background-color: rgba(229, 26, 45, 0.1); color: #e51a2d;">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>
                {{ session('error') }}
            </div>
        </div>
    @endif

    <form wire:submit.prevent="authenticate">
        <!-- Login Input -->
        <div class="mb-4">
            <label for="login" class="form-label fw-semibold text-secondary small">Email / Username</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input wire:model="login" type="text" id="login" class="form-control @error('login') is-invalid @enderror" placeholder="nama@indomaret.test atau username" required autocomplete="username" autofocus>
            </div>
            @error('login')
                <div class="invalid-feedback d-block mt-1 small">{{ $message }}</div>
            @enderror
        </div>

        <!-- Password Input -->
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label fw-semibold text-secondary small mb-0">Password</label>
            </div>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input wire:model="password" type="password" id="password" class="form-control @error('password') is-invalid @enderror" placeholder="••••••••" required autocomplete="current-password">
            </div>
            @error('password')
                <div class="invalid-feedback d-block mt-1 small">{{ $message }}</div>
            @enderror
        </div>

        <!-- Remember Me Checkbox -->
        <div class="mb-4 d-flex justify-content-between align-items-center">
            <div class="form-check">
                <input wire:model="remember" type="checkbox" class="form-check-input" id="remember">
                <label class="form-check-label text-secondary small" for="remember">Ingat Saya</label>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn btn-primary w-100 d-flex align-items-center justify-content-center gap-2" wire:loading.attr="disabled">
            <span wire:loading class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
            <span wire:loading.remove><i class="bi bi-box-arrow-in-right"></i></span>
            <span>Login</span>
        </button>
    </form>
    
    <div class="text-center mt-4 pt-2 border-top" style="border-color: rgba(0,0,0,0.05) !important;">
        <span class="text-muted small">Versi 1.0</span>
    </div>
</div>
