@extends('layouts.app')

@section('title', 'Kos Griya Widya 2 — Hunian nyaman khusus putri')

@section('content')
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow"><span class="eyebrow-dot"></span> Hunian khusus putri</span>
        <h1>Ruang nyaman untuk <em>tumbuh</em> dan beristirahat.</h1>
        <p>Kos Griya Widya 2 menghadirkan kamar terjangkau, fasilitas yang dibutuhkan sehari-hari, dan lingkungan yang dijaga bersama.</p>
        <div class="hero-actions">
            @if ($whatsappUrl)<a class="button button-dark" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Tanya ketersediaan <span>↗</span></a>@else<a class="button button-dark" href="#kontak">Tanya ketersediaan <span>↓</span></a>@endif
            <a class="text-link" href="#kamar">Jelajahi kamar <span>↓</span></a>
        </div>
        <div class="hero-footnote"><span class="avatar-stack"><i>G</i><i>W</i><i>2</i></span><span>Air & listrik sudah termasuk<br><strong>Lebih tenang tiap bulan</strong></span></div>
    </div>
    <div class="hero-art{{ $propertyPhotos->isNotEmpty() ? ' has-property-photo' : '' }}">
        @if ($propertyPhotos->isNotEmpty())
            <div class="property-hero-photo"><img src="{{ asset('storage/'.$propertyPhotos->first()->path) }}" alt="Kos Griya Widya 2"></div>
        @else
        <div class="sun-disc"></div>
        <div class="room-illustration">
            <div class="window"><span></span><span></span><i></i></div>
            <div class="plant"><i></i><i></i><i></i><b></b></div>
            <div class="bed"><div class="pillow"></div><div class="blanket"></div><div class="bed-leg"></div></div>
            <div class="nightstand"><i></i></div>
        </div>
        @endif
        <div class="availability-card"><span class="availability-icon">⌂</span><span><strong>{{ $vacancies }} kamar tersedia</strong><small>Hubungi penjaga untuk info terbaru</small></span><b>↗</b></div>
        <span class="art-caption">TEMPAT PULANG YANG TERASA AMAN</span>
    </div>
</section>

<section class="trust-strip">
    <div><strong>{{ $activeTenants }}@if ($tenantCountIsEstimate)<span>+</span>@endif</strong><span>penghuni aktif</span></div><i></i><div><strong>{{ $vacancies }}</strong><span>kamar kosong</span></div><i></i><div><strong>22.00</strong><span>batas jam malam</span></div>
</section>

<section class="section" id="kamar">
    <div class="section-heading"><div><span class="eyebrow">PILIH KAMARMU</span><h2>Nyaman, sesuai kebutuhan.</h2></div><p>Semua harga sudah termasuk air dan listrik. Tanyakan langsung untuk memastikan kamar tersedia.</p></div>
    <div class="room-grid">
        @foreach ($roomTypes as $index => $room)
        <article class="room-card room-plan-card">
            <div class="room-card-art room-art-{{ $index + 1 }}">
                @if ($typePhotos->has($room['type']))
                    <img class="room-photo" src="{{ asset('storage/'.$typePhotos[$room['type']]->first()->photo_path) }}" alt="Foto kamar {{ $room['name'] }}">
                @else
                    <div class="mini-window"></div>
                    <div class="mini-bed"></div>
                @endif
                <span class="room-availability">{{ $room['available'] ?? 'Tanya ketersediaan' }}</span>
            </div>
            <div class="room-card-body room-plan-body">
                <div class="room-title"><h3>{{ $room['type'] }}</h3><span>{{ $room['size'] }}</span></div>
                <p>{{ $room['detail'] }}</p>
                <div class="room-plan-price">
                    <strong>Rp {{ number_format($room['price'], 0, ',', '.') }}</strong>
                    <span>Per bulan</span>
                </div>
                <ul class="room-plan-features">
                    <li><span>▣</span> Kasur & bantal</li>
                    <li><span>▤</span> Meja belajar & kursi</li>
                    <li><span>▥</span> Lemari pakaian</li>
                    @if ($room['type'] === 'Kamar mandi dalam')
                        <li><span>⌂</span> Kamar mandi pribadi</li>
                    @endif
                    <li><span>⌁</span> Air & listrik sudah termasuk</li>
                    <li><span>⌂</span> Lingkungan khusus putri</li>
                </ul>
                @if ($roomWhatsappUrls[$room['type']] ?? null)
                    <a class="room-whatsapp-button" href="{{ $roomWhatsappUrls[$room['type']] }}" target="_blank" rel="noopener" aria-label="Tanya kamar {{ $room['name'] }} via WhatsApp">
                        Tanyakan kamar ini <span>↗</span>
                    </a>
                @else
                    <a class="room-whatsapp-button" href="#kontak">Tanyakan kamar ini <span>↓</span></a>
                @endif
            </div>
        </article>
        @endforeach
    </div>
</section>

<section class="section facilities-section" id="fasilitas">
    <div class="section-heading"><div><span class="eyebrow">FASILITAS</span><h2>Yang penting, sudah tersedia.</h2></div><p>Dirancang supaya aktivitas harianmu tetap nyaman, praktis, dan terasa seperti di rumah.</p></div>
    <div class="facility-grid">
        <article class="facility-card"><span>01</span><div class="facility-icon">▱</div><h3>Fasilitas kamar</h3><p>Kasur & bantal, meja belajar, kursi, dan lemari pakaian.</p></article>
        <article class="facility-card"><span>02</span><div class="facility-icon">⌂</div><h3>Dapur bersama</h3><p>Dua area dapur yang dapat digunakan bersama penghuni.</p></article>
        <article class="facility-card"><span>03</span><div class="facility-icon">❄</div><h3>Kulkas bersama</h3><p>Dua kulkas bersama untuk menyimpan kebutuhanmu.</p></article>
        <article class="facility-card"><span>04</span><div class="facility-icon">◉</div><h3>Keamanan & kenyamanan</h3><p>CCTV dan area jemuran untuk mendukung keseharian.</p></article>
    </div>
</section>

<section class="rules-map section">
    <div class="rules-panel"><span class="eyebrow">HIDUP NYAMAN BERSAMA</span><h2>Aturan sederhana, saling menjaga.</h2><ul class="rules-list"><li><span>01</span><div><strong>Jam malam pukul 22.00 WIB</strong><p>Jika ada kegiatan di luar, izin kepada Pak Prayit dengan alasan yang jelas.</p></div></li><li><span>02</span><div><strong>Tamu menginap maksimal 2 malam</strong><p>Mohon informasikan kepada penjaga kos.</p></div></li><li><span>03</span><div><strong>Tamu laki-laki tidak masuk area kamar</strong><p>Pertemuan hanya di ruang tamu atau area luar.</p></div></li></ul></div>
    <div class="map-panel" id="lokasi"><div class="map-heading"><span class="eyebrow">LOKASI</span><h3>Mudah ditemukan.</h3><p>Kos Griya Widya 2</p>@if ($address)<p class="map-address-text"><small>{{ $address }}</small></p>@endif</div>@if ($mapUrl)<iframe title="Peta lokasi Kos Griya Widya 2" src="{{ $mapUrl }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><a class="map-link" href="{{ $mapUrl }}" target="_blank" rel="noopener">Buka OpenStreetMap ↗</a>@else<div class="map-placeholder"><span>⌖</span><p>Lokasi peta akan ditampilkan setelah koordinat diatur.</p></div>@endif</div>
</section>

<section class="contact-banner" id="kontak"><div><span class="eyebrow">ADA YANG INGIN DITANYAKAN?</span><h2>Mulai dengan menyapa Pak Prayit.</h2><p>Tanyakan kamar yang tersedia, jadwal kunjungan, atau informasi lainnya.</p></div>@if ($whatsappUrl)<a class="button button-light" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Hubungi via WhatsApp <span>↗</span></a>@else<a class="button button-light" href="{{ route('login') }}">Masuk ke akun <span>↗</span></a>@endif</section>
@endsection
