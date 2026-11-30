<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kos Griya Widya 2')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">G</span><span>Kos Griya Widya 2<small>Kos khusus putri</small></span></a>
        <nav class="main-nav">
            @auth
                @if (auth()->user()->role === 'tenant')
                    <a href="{{ route('resident.bills') }}">Tagihan saya</a>
                @elseif (auth()->user()->role === 'warden')
                    <a href="{{ route('warden.bills') }}">Tagihan</a><a href="{{ route('warden.payment-archive') }}">Arsip bukti</a><a href="{{ route('warden.residents') }}">Penghuni & kamar</a>
                @else
                    <a href="{{ route('dashboard') }}">Dashboard owner</a><a href="{{ route('owner.payments') }}">Arsip pembayaran</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-button" type="submit">Keluar</button></form>
            @else
                <details class="public-menu">
                    <summary class="menu-toggle" aria-label="Buka menu navigasi">
                        <span></span><span></span><span></span>
                        <span class="sr-only">Menu navigasi</span>
                    </summary>
                    <div class="public-menu-panel">
                        <a href="{{ route('home') }}#kamar">Tipe kamar</a>
                        <a href="{{ route('home') }}#fasilitas">Fasilitas</a>
                        <a href="{{ route('home') }}#lokasi">Aturan & lokasi</a>
                        <a class="public-menu-login" href="{{ route('login') }}">Masuk penghuni</a>
                    </div>
                </details>
            @endauth
        </nav>
    </header>
    <main class="page-shell">
        @if (session('success'))<div class="alert success">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="alert error"><strong>Mohon periksa kembali:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="footer-brand">
            <strong>Kos Griya Widya 2</strong>
            <span>© {{ date('Y') }} · Hunian nyaman dan aman untuk putri</span>
            @if (config('kost.address'))
                <p class="footer-street">📍 {{ config('kost.address') }}</p>
            @endif
        </div>
        <div class="footer-contact">
            @if (config('kost.whatsapp_number'))
                @php($cleanNumber = preg_replace('/\D+/', '', (string) config('kost.whatsapp_number')))
                <span class="footer-contact-label">Kontak Penjaga (Pak Prayit):</span>
                <a class="footer-wa-link" href="https://wa.me/{{ $cleanNumber }}" target="_blank" rel="noopener">
                    <span class="wa-icon">💬</span> WhatsApp: +{{ config('kost.whatsapp_number') }} ↗
                </a>
            @endif
        </div>
    </footer>
</body>
</html>
