<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' — ' . config('app.name', 'YKS - Keliling Sentul') : config('app.name', 'YKS - Keliling Sentul') . ' · Petualangan Jelajah Alam & Wisata Sentul' }}</title>
    <meta name="description" content="Yuk Keliling Sentul (YKS) - Jelajahi rute perbukitan, jalur tanah offroad 4x4, curug tersembunyi, dan pesona alam Sentul bersama pemandu lokal berpengalaman.">
    <link rel="icon" type="image/png" href="/favicon.png">
    
    <!-- Local Bundled Fonts: Montserrat (Heading) & Inter (Body) -->
    <link rel="stylesheet" href="/assets/vendor/fonts/fonts.css">
    
    <!-- Bootstrap Icons (Local Offline) -->
    <link rel="stylesheet" href="/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    
    <!-- Custom Style (Root-relative with fast static cache) -->
    <link rel="stylesheet" href="/assets/css/style.css?v=2.9">
</head>
<body>

<!-- Main Header (Figma 88px Desktop / 76px Mobile) -->
<header class="main-header">
    <div class="container header-inner">
        <!-- Logo & Brand Identity -->
        <a href="{{ route('home') }}" class="brand-logo">
            <div class="logo-icon-box">
                <img src="/assets/images/logo-yks.png" alt="Logo YKS - Yuk Keliling Sentul" class="brand-logo-img">
            </div>
            <div class="logo-brand-info">
                <span class="logo-brand-title">YKS</span>
                <span class="logo-brand-subtitle">Yuk Keliling Sentul</span>
            </div>
        </a>

        <!-- Desktop Navigation Menu -->
        <nav class="nav-menu">
            <a href="{{ route('home') }}" class="nav-link-item {{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
            <a href="{{ route('about') }}" class="nav-link-item {{ request()->routeIs('about') ? 'active' : '' }}">Tentang YKS</a>
            <a href="{{ route('packages.index') }}" class="nav-link-item {{ request()->routeIs('packages.*') ? 'active' : '' }}">Paket</a>
            <a href="{{ route('gallery') }}" class="nav-link-item {{ request()->routeIs('gallery') ? 'active' : '' }}">Galeri & Testimoni</a>
            <a href="{{ route('info') }}" class="nav-link-item {{ request()->routeIs('info') ? 'active' : '' }}">Informasi</a>
        </nav>

        <!-- Header Actions & CTA (Tanpa Login User — Langsung Lacak Status Booking & Reservasi) -->
        <div class="header-right">
            <a href="{{ route('booking.track') }}" class="btn btn-outline btn-sm d-none-mobile" title="Lacak Status Booking" style="padding: 10px 16px;">
                <i class="bi bi-search"></i> Lacak Status Booking
            </a>

            <!-- CTA Reservasi Sekarang ↗ (Desktop) -->
            <a href="{{ route('booking.create') }}" class="btn btn-primary d-none-mobile" style="padding: 12px 20px;">
                Reservasi Sekarang &nbsp;↗
            </a>

            <!-- Mobile Reservasi Link (Figma Seluler Header) -->
            <a href="{{ route('booking.create') }}" class="mobile-header-reservasi">
                Reservasi
            </a>

            <!-- Mobile Hamburger Toggle (Figma 3-Line Menu Icon) -->
            <button type="button" class="mobile-nav-toggle" id="mobileMenuBtn" onclick="toggleMobileNav()" aria-label="Buka Menu Navigasi" aria-expanded="false">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
        </div>
    </div>
</header>

<!-- Mobile Drawer Navigation (Placed outside header so backdrop-filter does not clip fixed positioning) -->
<div class="mobile-drawer" id="mobileDrawer" onclick="handleDrawerBackdrop(event)" aria-hidden="true">
    <div class="mobile-drawer-content" role="dialog" aria-modal="true" aria-label="Menu Navigasi Seluler">
        <div class="mobile-drawer-header">
            <a href="{{ route('home') }}" class="brand-logo" onclick="closeMobileNav()">
                <div class="logo-icon-box" style="width: 40px; height: 40px;">
                    <img src="/assets/images/logo-yks.png" alt="Logo YKS - Yuk Keliling Sentul" class="brand-logo-img">
                </div>
                <div class="logo-brand-info">
                    <span class="logo-brand-title" style="font-size: 1.25rem;">YKS</span>
                    <span class="logo-brand-subtitle">Yuk Keliling Sentul</span>
                </div>
            </a>
            <button type="button" class="mobile-drawer-close" onclick="closeMobileNav()" aria-label="Tutup Menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="mobile-drawer-section-label">MENU JELAJAH</div>

        <nav class="mobile-drawer-links">
            <a href="{{ route('home') }}" class="mobile-drawer-link {{ request()->routeIs('home') ? 'active' : '' }}" onclick="closeMobileNav()">
                <span class="mobile-drawer-link-left">
                    <span class="mobile-drawer-icon"><i class="bi bi-house-door"></i></span>
                    <span>Beranda</span>
                </span>
                <i class="bi bi-chevron-right mobile-drawer-arrow"></i>
            </a>
            <a href="{{ route('about') }}" class="mobile-drawer-link {{ request()->routeIs('about') ? 'active' : '' }}" onclick="closeMobileNav()">
                <span class="mobile-drawer-link-left">
                    <span class="mobile-drawer-icon"><i class="bi bi-compass"></i></span>
                    <span>Tentang YKS</span>
                </span>
                <i class="bi bi-chevron-right mobile-drawer-arrow"></i>
            </a>
            <a href="{{ route('packages.index') }}" class="mobile-drawer-link {{ request()->routeIs('packages.*') ? 'active' : '' }}" onclick="closeMobileNav()">
                <span class="mobile-drawer-link-left">
                    <span class="mobile-drawer-icon"><i class="bi bi-signpost-2"></i></span>
                    <span>Paket Wisata</span>
                </span>
                <i class="bi bi-chevron-right mobile-drawer-arrow"></i>
            </a>
            <a href="{{ route('gallery') }}" class="mobile-drawer-link {{ request()->routeIs('gallery') ? 'active' : '' }}" onclick="closeMobileNav()">
                <span class="mobile-drawer-link-left">
                    <span class="mobile-drawer-icon"><i class="bi bi-images"></i></span>
                    <span>Galeri & Testimoni</span>
                </span>
                <i class="bi bi-chevron-right mobile-drawer-arrow"></i>
            </a>
            <a href="{{ route('info') }}" class="mobile-drawer-link {{ request()->routeIs('info') ? 'active' : '' }}" onclick="closeMobileNav()">
                <span class="mobile-drawer-link-left">
                    <span class="mobile-drawer-icon"><i class="bi bi-info-circle"></i></span>
                    <span>Informasi Admin & Bank</span>
                </span>
                <i class="bi bi-chevron-right mobile-drawer-arrow"></i>
            </a>
            <a href="{{ route('booking.track') }}" class="mobile-drawer-link {{ request()->routeIs('booking.track') ? 'active' : '' }}" onclick="closeMobileNav()">
                <span class="mobile-drawer-link-left">
                    <span class="mobile-drawer-icon"><i class="bi bi-search"></i></span>
                    <span>Lacak Status Booking</span>
                </span>
                <i class="bi bi-chevron-right mobile-drawer-arrow"></i>
            </a>
        </nav>

        <div class="mobile-drawer-footer">
            <a href="{{ route('booking.create') }}" class="btn btn-primary btn-block" style="padding: 13px 20px; margin-bottom: 10px;" onclick="closeMobileNav()">
                Reservasi Sekarang &nbsp;↗
            </a>
            <a href="{{ route('booking.track') }}" class="btn btn-outline btn-block" style="padding: 11px 16px; font-size: 0.88rem;" onclick="closeMobileNav()">
                <i class="bi bi-search"></i> Lacak Status Booking
            </a>

            <div class="mobile-drawer-meta">
                <span><i class="bi bi-clock"></i> Layanan Admin: 08.00 – 17.00 WIB</span>
            </div>
        </div>
    </div>
</div>

<!-- Flash Alerts Notification -->
<div class="container" style="margin-top: 20px;">
    @if (session('success'))
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('success') }}</div>
        </div>
    @endif

    @if (session('danger') || session('error'))
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('danger') ?? session('error') }}</div>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning" style="background-color: #FEF3C7; border: 1px solid #FCD34D; color: #92400E; padding: 14px 18px; border-radius: var(--radius-md); display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
            <i class="bi bi-exclamation-circle-fill" style="font-size: 1.25rem;"></i>
            <div>{{ session('warning') }}</div>
        </div>
    @endif

    @if (session('info'))
        <div class="alert alert-info">
            <i class="bi bi-info-circle-fill"></i>
            <div>{{ session('info') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" style="display: block;">
            <strong>Mohon periksa data formulir:</strong>
            <ul style="margin-left: 20px; margin-top: 6px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>

<!-- Main Page Body Content -->
<main>
    @yield('content')
</main>

@unless($hideFooter ?? request()->routeIs('booking.*', 'payment.*'))
<!-- Footer (Kaki Halaman - Figma Deep Forest #1F3D2B) -->
<footer class="figma-footer">
    <div class="container">
        <div class="footer-top-grid">
            <!-- Brand & Tagline -->
            <div>
                <div class="footer-brand-header">
                    <img src="/assets/images/logo-yks.png" alt="Logo YKS - Yuk Keliling Sentul" class="footer-brand-logo">
                    <div>
                        <h3 class="footer-brand-title" style="margin-bottom: 2px;">YKS</h3>
                        <span class="footer-brand-sub" style="margin-bottom: 0;">Yuk Keliling Sentul</span>
                    </div>
                </div>
                <p class="footer-brand-bio">
                    Jauh dari rutinitas. Dekat dengan alam. Jelajahi rute perbukitan, jalur tanah offroad 4x4, dan keindahan tersembunyi Sentul bersama tim kami.
                </p>
                <a href="https://instagram.com/yuk_keliling_sentul" target="_blank" class="footer-social-pill">
                    <i class="bi bi-instagram"></i> Instagram · @yuk_keliling_sentul
                </a>
            </div>

            <!-- Navigation Links -->
            <div>
                <h4 class="footer-heading">Jelajahi YKS</h4>
                <ul class="footer-nav-list">
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('about') }}">Tentang YKS</a></li>
                    <li><a href="{{ route('packages.index') }}">Katalog Paket Wisata</a></li>
                    <li><a href="{{ route('gallery') }}">Galeri & Testimoni</a></li>
                    <li><a href="{{ route('info') }}">Informasi Admin & Bank</a></li>
                    <li><a href="{{ route('booking.track') }}">Lacak Status Booking</a></li>
                </ul>
            </div>

            <!-- Meet Us & Contact -->
            <div class="footer-contact-info">
                <h4 class="footer-heading">Temui Kami</h4>
                <p>
                    <strong>Basecamp Yuk Keliling Sentul</strong><br>
                    Kawasan Hambalang & Sentul, Babakan Madang, Kabupaten Bogor, Jawa Barat 16810
                </p>
                <p>
                    <strong>Jam Layanan Admin:</strong><br>
                    Senin – Minggu · 08.00 – 17.00 WIB
                </p>
                <p>
                    <strong>WhatsApp Booking & Konsultasi:</strong><br>
                    <a href="https://wa.me/{{ env('WHATSAPP_NUMBER', '6281210842032') }}" target="_blank" style="color: #6ee7b7; font-weight: 700; display: block;">
                        <i class="bi bi-whatsapp"></i> 0812-1084-2032
                    </a>
                    <a href="https://wa.me/6285770715553" target="_blank" style="color: #6ee7b7; font-weight: 700; display: block; margin-top: 2px;">
                        <i class="bi bi-whatsapp"></i> 0857-7071-5553
                    </a>
                </p>
            </div>
        </div>

        <!-- Footer Bottom Bar -->
        <div class="footer-bottom-bar">
            <span>&copy; 2026 Yuk Keliling Sentul. Hak cipta dilindungi undang-undang.</span>
            <span>Data operasional, ulasan & reservasi dikelola resmi oleh sistem YKS Sentul.</span>
        </div>
    </div>
</footer>
@endunless

<!-- Floating WhatsApp Action -->
<a href="https://wa.me/{{ env('WHATSAPP_NUMBER', '6281234567890') }}?text=Halo%20Admin%20YKS,%20saya%20tertarik%20tanya%20paket%20wisata%20Sentul" 
   class="floating-wa" 
   target="_blank" 
   aria-label="Chat WhatsApp Admin">
    <i class="bi bi-whatsapp" style="font-size: 1.25rem;"></i>
    <span class="floating-wa-text">Konsultasi Trip</span>
</a>

<!-- Interactive Scripts -->
<script>
    function toggleUserDropdown() {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown) dropdown.classList.toggle('show');
    }

    function closeMobileNav() {
        const drawer = document.getElementById('mobileDrawer');
        const btn = document.getElementById('mobileMenuBtn');
        if (drawer) {
            drawer.classList.remove('active');
            drawer.setAttribute('aria-hidden', 'true');
        }
        if (btn) btn.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    function toggleMobileNav() {
        const drawer = document.getElementById('mobileDrawer');
        const btn = document.getElementById('mobileMenuBtn');
        if (!drawer) return;
        const isActive = drawer.classList.toggle('active');
        drawer.setAttribute('aria-hidden', isActive ? 'false' : 'true');
        if (btn) btn.setAttribute('aria-expanded', isActive ? 'true' : 'false');
        document.body.style.overflow = isActive ? 'hidden' : '';
    }

    function handleDrawerBackdrop(event) {
        if (event.target.id === 'mobileDrawer') {
            closeMobileNav();
        }
    }

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeMobileNav();
        }
    });

    window.addEventListener('pageshow', function() {
        closeMobileNav();
    });

    document.addEventListener('click', function(event) {
        if (event.target instanceof Element && !event.target.closest('#userBtn') && !event.target.closest('#userDropdown')) {
            const dropdown = document.getElementById('userDropdown');
            if (dropdown && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show');
            }
        }
        }
    });

    // Sinkronisasi otomatis token CSRF agar form tidak 419 Page Expired saat pindah tab / halaman idle / browser back
    function syncCsrfTokens() {
        fetch("{{ route('csrf.token') }}", {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(res) { return res.ok ? res.json() : null; })
        .then(function(data) {
            if (data && data.token) {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.setAttribute('content', data.token);
                document.querySelectorAll('input[name="_token"]').forEach(function(inp) {
                    inp.value = data.token;
                });
            }
        })
        .catch(function() {});
    }

    window.addEventListener('focus', syncCsrfTokens);
    window.addEventListener('pageshow', function(e) {
        if (e.persisted) syncCsrfTokens();
    });
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') syncCsrfTokens();
    });
    setInterval(syncCsrfTokens, 300000);
</script>
@yield('scripts')
</body>
</html>
