@extends('layouts.app')

@section('title', 'Ringkasan Owner — Kos Griya Widya 2')

@section('content')
<div class="dashboard-heading">
    <div><span class="eyebrow">RINGKASAN USAHA</span><h1>Dashboard owner</h1><p>Pantau operasional Kos Griya Widya 2 bulan ini.</p></div>
    <span class="date-pill">{{ now()->translatedFormat('F Y') }}</span>
</div>
<section class="dashboard-stats" aria-label="Ringkasan operasional">
    <article class="dashboard-stat dashboard-stat-income"><span class="dashboard-stat-icon">↗</span><span class="dashboard-stat-label">Pemasukan bulan ini</span><strong>Rp {{ number_format($revenue, 0, ',', '.') }}</strong><small>Pembayaran yang sudah diverifikasi</small></article>
    <article class="dashboard-stat"><span class="dashboard-stat-icon">⌂</span><span class="dashboard-stat-label">Keterisian kamar</span><strong>{{ $occupiedRooms }} <small>/ {{ $totalRooms }}</small></strong><div class="dashboard-occupancy"><span style="width: {{ $totalRooms ? round($occupiedRooms / $totalRooms * 100) : 0 }}%"></span></div><small>{{ $occupiedRooms }} terisi · {{ $vacantRooms }} kamar kosong</small></article>
    <article class="dashboard-stat"><span class="dashboard-stat-icon">♡</span><span class="dashboard-stat-label">Penghuni aktif</span><strong>{{ $activeTenants }}</strong><small>Penghuni terdaftar dan aktif</small></article>
    <article class="dashboard-stat"><span class="dashboard-stat-icon">◷</span><span class="dashboard-stat-label">Bukti menunggu verifikasi</span><strong>{{ $proofCount }}</strong><small>Perlu ditinjau Pak Prayit</small></article>
</section>
<section class="dashboard-panel revenue-chart-panel" aria-labelledby="revenue-chart-title">
    <div class="dashboard-panel-heading"><div><span class="eyebrow">PEMASUKAN</span><h2 id="revenue-chart-title">Diagram pemasukan 6 bulan terakhir</h2><p>Tagihan berstatus lunas, dari verifikasi bukti atau pembaruan status oleh Pak Prayit.</p></div><a class="dashboard-link" href="{{ route('owner.payments') }}">Lihat bukti bayar <span>↗</span></a></div>
    <div class="revenue-chart" role="img" aria-label="Diagram pemasukan bulanan enam bulan terakhir, hanya pembayaran yang telah diverifikasi">
        @foreach ($revenueChart as $month)
            <div class="revenue-chart-column" aria-label="{{ $month['label'] }}: Rp {{ number_format($month['amount'], 0, ',', '.') }}">
                <span class="revenue-chart-amount">Rp {{ number_format($month['amount'], 0, ',', '.') }}</span>
                <div class="revenue-chart-track"><span class="revenue-chart-bar" style="height: {{ $month['height'] }}%"></span></div>
                <span class="revenue-chart-label">{{ $month['label'] }}</span>
            </div>
        @endforeach
    </div>
</section>
<section class="dashboard-callout">
    <span class="dashboard-callout-icon">☼</span><div><strong>Pengingat aturan kos</strong><p>Jam malam pukul <b>22.00 WIB</b>. Penghuni yang pulang terlambat wajib izin kepada Pak Prayit.</p></div>
</section>
<section class="dashboard-panel">
    <div class="dashboard-panel-heading"><div><span class="eyebrow">GALERI KAMAR</span><h2>Kamar dan ketersediaan</h2><p>Foto kamar yang tersimpan di data inventaris kos.</p></div><a class="dashboard-link" href="{{ route('home') }}">Katalog publik <span>↗</span></a></div>
    <div class="dashboard-room-grid">
        @forelse ($rooms as $room)
            <article class="dashboard-room-card">
                <div class="dashboard-room-photo">
                    @if ($room->photo_path)
                        <img src="{{ asset('storage/'.$room->photo_path) }}" alt="Foto {{ $room->name }}">
                    @else
                        <span class="dashboard-room-placeholder">⌂</span>
                        <span class="dashboard-photo-note">Foto belum diunggah</span>
                    @endif
                    <span class="dashboard-room-status {{ $room->status === 'occupied' ? 'is-occupied' : 'is-vacant' }}">{{ $room->status === 'occupied' ? 'Terisi' : 'Kosong' }}</span>
                </div>
                <div class="dashboard-room-info"><div><strong>{{ $room->name }}</strong><span>{{ $room->type }} · {{ $room->size ?? 'Ukuran belum diatur' }}</span></div><b>Rp {{ number_format($room->monthly_price, 0, ',', '.') }}<small>/bln</small></b></div>
            </article>
        @empty
            <div class="dashboard-empty"><span>⌂</span><p>Data kamar belum ditambahkan. Minta Pak Prayit melengkapi inventaris kamar.</p></div>
        @endforelse
    </div>
    <div class="dashboard-room-note">Tipe kamar: 3 × 3 m (Rp 700.000), 2 × 2 m (Rp 575.000), dan kamar mandi dalam (Rp 700.000).</div>
</section>
<section class="dashboard-panel">
    <div class="dashboard-panel-heading"><div><span class="eyebrow">ARSIP PEMBAYARAN</span><h2>Bukti transfer terbaru</h2><p>Pratinjau bukti dan status verifikasi pembayaran penghuni.</p></div><a class="dashboard-link" href="{{ route('owner.payments') }}">Lihat arsip <span>↗</span></a></div>
    @if ($recentProofs->isEmpty())
        <div class="dashboard-empty"><span>✓</span><p>Belum ada bukti pembayaran. Bukti yang diunggah penghuni akan muncul di sini.</p></div>
    @else
        <div class="table-wrap dashboard-table-wrap"><table><thead><tr><th>Penghuni</th><th>Bulan tagihan</th><th>Jumlah</th><th>Status bukti</th><th>Pratinjau</th></tr></thead><tbody>
        @foreach ($recentProofs as $proof)
            <tr><td><strong>{{ $proof->bill->tenant->name }}</strong><small>{{ $proof->bill->tenant->email }}</small></td><td>{{ $proof->bill->billing_month->translatedFormat('F Y') }}</td><td>Rp {{ number_format($proof->bill->amount, 0, ',', '.') }}</td><td><span class="status status-{{ $proof->status }}">{{ $proof->status === 'pending' ? 'Menunggu' : ($proof->status === 'approved' ? 'Diterima' : 'Ditolak') }}</span></td><td><a class="dashboard-proof-link" href="{{ route('proof.show', $proof) }}" target="_blank" rel="noopener">Lihat foto bukti <span>↗</span></a></td></tr>
        @endforeach
        </tbody></table></div>
    @endif
</section>
@endsection
