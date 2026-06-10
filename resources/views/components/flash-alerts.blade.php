<div class="w-100 no-print">
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 d-flex align-items-center gap-2 mb-4" role="alert" style="background-color: rgba(229, 26, 45, 0.1); color: #e51a2d;">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding: 1.25rem;"></button>
        </div>
    @endif
    @if (session()->has('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 d-flex align-items-center gap-2 mb-4" role="alert" style="background-color: rgba(25, 135, 84, 0.1); color: #198754;">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" style="padding: 1.25rem;"></button>
        </div>
    @endif
</div>
