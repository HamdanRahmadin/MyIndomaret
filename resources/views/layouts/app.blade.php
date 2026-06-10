<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'My Indomaret' }}</title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <!-- Vite CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    @livewireStyles
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar no-print">
        <div class="sidebar-brand d-flex flex-column">
            <h5 class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-shop text-primary" style="color: #ffc72c !important;"></i>
                <span><span style="color: #e51a2d;">My</span> Indomaret</span>
            </h5>
            <span class="small" style="font-size: 0.75rem; color: rgba(255, 255, 255, 0.8) !important; line-height: 1.3; margin-top: 2px;">Sistem Managemen Indomaret</span>
            
            <!-- Indomaret Stripe Accent -->
            <div class="d-flex rounded mt-2 overflow-hidden" style="height: 3px; width: 100%;">
                <div style="background-color: #004b87; flex-grow: 1;"></div>
                <div style="background-color: #e51a2d; flex-grow: 1;"></div>
                <div style="background-color: #ffc72c; flex-grow: 1;"></div>
            </div>
        </div>

        <ul class="sidebar-menu">
            @if(auth()->user()->isAdmin())
                <div class="menu-label">Menu Admin</div>
                <li class="menu-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <a href="{{ route('admin.dashboard') }}">
                        <i class="bi bi-speedometer2"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <div class="menu-label">Master Data</div>
                <li class="menu-item {{ request()->routeIs('admin.categories') ? 'active' : '' }}">
                    <a href="{{ route('admin.categories') }}">
                        <i class="bi bi-tags"></i>
                        <span>Kategori Produk</span>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.suppliers') ? 'active' : '' }}">
                    <a href="{{ route('admin.suppliers') }}">
                        <i class="bi bi-truck"></i>
                        <span>Data Supplier</span>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.products') ? 'active' : '' }}">
                    <a href="{{ route('admin.products') }}">
                        <i class="bi bi-box-seam"></i>
                        <span>Produk Barang</span>
                    </a>
                </li>
                
                <div class="menu-label">Inventori</div>
                <li class="menu-item {{ request()->routeIs('admin.restock') ? 'active' : '' }}">
                    <a href="{{ route('admin.restock') }}">
                        <i class="bi bi-cart-plus"></i>
                        <span>Restock Supplier</span>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.opname') ? 'active' : '' }}">
                    <a href="{{ route('admin.opname') }}">
                        <i class="bi bi-sliders2"></i>
                        <span>Stock Opname</span>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('admin.mutasi') ? 'active' : '' }}">
                    <a href="{{ route('admin.mutasi') }}">
                        <i class="bi bi-clock-history"></i>
                        <span>Kartu Mutasi Stok</span>
                    </a>
                </li>
            @endif

            @if(auth()->user()->isKasir())
                <div class="menu-label">Transaksi Kasir</div>
                <li class="menu-item {{ request()->routeIs('pos.console') ? 'active' : '' }}">
                    <a href="{{ route('pos.console') }}">
                        <i class="bi bi-cash-coin"></i>
                        <span>POS Kasir</span>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('pos.returns') ? 'active' : '' }}">
                    <a href="{{ route('pos.returns') }}">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Retur Penjualan</span>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('pos.history') ? 'active' : '' }}">
                    <a href="{{ route('pos.history') }}">
                        <i class="bi bi-clock-history"></i>
                        <span>Riwayat Shift & Mutasi</span>
                    </a>
                </li>
            @endif

            @if(auth()->user()->isManager())
                <div class="menu-label">Menu Manager</div>
                <li class="menu-item {{ request()->routeIs('manager.dashboard') ? 'active' : '' }}">
                    <a href="{{ route('manager.dashboard') }}">
                        <i class="bi bi-graph-up-arrow"></i>
                        <span>Dashboard Analitik</span>
                    </a>
                </li>
                
                <div class="menu-label">Keuangan & Laporan</div>
                <li class="menu-item {{ request()->routeIs('manager.reports') ? 'active' : '' }}">
                    <a href="{{ route('manager.reports') }}">
                        <i class="bi bi-file-earmark-bar-graph"></i>
                        <span>Laporan Penjualan</span>
                    </a>
                </li>
                <li class="menu-item {{ request()->routeIs('manager.shifts') ? 'active' : '' }}">
                    <a href="{{ route('manager.shifts') }}">
                        <i class="bi bi-wallet2"></i>
                        <span>Laporan Shift Kasir</span>
                    </a>
                </li>
                
                <div class="menu-label">Stok Audit (Read-Only)</div>
                <li class="menu-item {{ request()->routeIs('manager.mutasi') ? 'active' : '' }}">
                    <a href="{{ route('manager.mutasi') }}">
                        <i class="bi bi-journal-text"></i>
                        <span>Kartu Mutasi Stok</span>
                    </a>
                </li>

                <div class="menu-label">Akun Pengguna</div>
                <li class="menu-item {{ request()->routeIs('manager.users') ? 'active' : '' }}">
                    <a href="{{ route('manager.users') }}">
                        <i class="bi bi-people"></i>
                        <span>Kelola Pengguna</span>
                    </a>
                </li>

                <div class="menu-label">Pengaturan Sistem</div>
                <li class="menu-item {{ request()->routeIs('manager.settings') ? 'active' : '' }}">
                    <a href="{{ route('manager.settings') }}">
                        <i class="bi bi-gear"></i>
                        <span>Pengaturan POS</span>
                    </a>
                </li>
            @endif
        </ul>

        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center text-white flex-shrink-0" style="width: 40px; height: 40px; background-color: rgba(255,255,255,0.15) !important;">
                    <i class="bi bi-person-fill fs-5 lh-1"></i>
                </div>
                <div class="d-flex flex-column justify-content-center text-white overflow-hidden">
                    <span class="fw-semibold text-truncate" style="max-width: 150px; font-size: 0.875rem; line-height: 1.2;">{{ auth()->user()->username }}</span>
                    @php
                        $displayRole = match(auth()->user()->role) {
                            'admin' => 'Admin Gudang',
                            'kasir' => 'Kasir',
                            'manager' => 'Owner',
                            default => auth()->user()->role
                        };
                    @endphp
                    <span class="text-white-50 text-uppercase mt-1" style="font-size: 0.65rem; font-weight: 700; letter-spacing: 0.5px;">{{ $displayRole }}</span>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Header -->
        <header class="main-header no-print">
            <div class="d-flex align-items-center gap-3">
                <h4 class="mb-0 fw-bold text-dark">{{ $title ?? 'Dashboard' }}</h4>
                @if(auth()->user()->isKasir())
                    @php
                        // Cache the active session lookup in the request cycle
                        $activeSession = \App\Models\CashierSession::where('user_id', auth()->id())
                            ->where('status', 'open')
                            ->select(['id', 'kas_awal', 'user_id', 'status'])
                            ->first();
                    @endphp
                    @if($activeSession)
                        <span class="badge bg-success d-flex align-items-center gap-1">
                            <i class="bi bi-circle-fill" style="font-size: 0.5rem;"></i> Shift Aktif: Kas Awal Rp {{ number_format($activeSession->kas_awal, 0, ',', '.') }}
                        </span>
                    @else
                        <span class="badge bg-danger d-flex align-items-center gap-1">
                            <i class="bi bi-lock-fill"></i> Sesi Kasir Terkunci (Buka Shift)
                        </span>
                    @endif
                @endif
            </div>

            <!-- Right Nav Icons -->
            <div class="d-flex align-items-center gap-4">
                <div class="text-secondary small d-none d-md-block">
                    <i class="bi bi-calendar3 me-1"></i> {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}
                </div>
                
                <!-- Logout link -->
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1 px-3" style="border-radius: 8px;">
                        <i class="bi bi-box-arrow-right"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <!-- Content Body -->
        <main class="content-body">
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

            {{ $slot }}
        </main>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    @livewireScripts
</body>
</html>
