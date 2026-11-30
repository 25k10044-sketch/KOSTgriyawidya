@extends('layouts.app')

@section('title', 'Penghuni & kamar — Kos Griya Widya 2')

@section('content')
<div class="page-heading"><div><span class="eyebrow">OPERASIONAL</span><h1>Penghuni & kamar</h1><p>Catat penghuni baru, ubah status akun, dan perbarui status kamar.</p></div><a class="button button-dark" href="{{ route('warden.bills') }}">Kelola tagihan <span>→</span></a></div>
<div class="split-content">
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">DATA KAMAR</span><h2>Tambahkan kamar</h2></div></div>
        <form method="POST" action="{{ route('warden.rooms.store') }}" class="stack-form" enctype="multipart/form-data">@csrf
            <label>Nama / nomor kamar<input name="name" value="{{ old('name') }}" required maxlength="50" placeholder="Contoh: Kamar 01"></label>
            <label>Tipe kamar<select name="type" required><option value="Standard">Tipe 1 — Standard (Rp 700.000)</option><option value="Ekonomis">Tipe 2 — Ekonomis (Rp 575.000)</option><option value="Kamar mandi dalam">Kamar mandi dalam (Rp 700.000)</option></select></label>
            <label>Ukuran kamar<input name="size" value="{{ old('size') }}" maxlength="50" placeholder="Contoh: 3 x 3 m"></label>
            <label>Foto untuk tipe kamar yang dipilih (opsional)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>Foto tampil pada kartu publik tipe kamar ini. JPG, PNG, atau WEBP · Maks. 5 MB</small></label>
            <label>Status awal<select name="status" required><option value="vacant">Kosong</option><option value="occupied">Terisi</option></select></label>
            <button class="button button-outline full-button" type="submit">Tambahkan kamar <span>+</span></button>
        </form>
    </section>
    <section class="panel pending-registrations"><div class="panel-heading"><div><span class="eyebrow">PENDAFTARAN GOOGLE</span><h2>{{ $pendingRegistrations->count() }} menunggu persetujuan</h2></div></div>
        @forelse ($pendingRegistrations as $pending)
            <article class="pending-registration">
                <div class="pending-registration-identity"><strong>{{ $pending->name }}</strong><small>{{ $pending->email }} · Mendaftar {{ $pending->created_at->translatedFormat('d M Y') }}</small></div>
                <form method="POST" action="{{ route('warden.residents.destroy', $pending) }}" onsubmit="return confirm('Hapus data pendaftar ini? Akun tersebut perlu mendaftar ulang.')">
                    @csrf
                    @method('DELETE')
                    <button class="small-button delete-button" type="submit">Hapus pendaftar</button>
                </form>
                <form method="POST" action="{{ route('warden.residents.approve', $pending) }}" class="stack-form">@csrf @method('PATCH')
                    <label>Nomor WhatsApp<input name="phone" value="{{ old('phone') }}" required maxlength="30" placeholder="08xxxxxxxxxx"></label>
                    <label>Pilih kamar kosong<select name="room_id" required><option value="">Pilih kamar</option>@foreach ($vacantRooms as $room)<option value="{{ $room->id }}">{{ $room->name }} · {{ $room->type }} · Rp {{ number_format($room->monthly_price, 0, ',', '.') }}/bln</option>@endforeach</select></label>
                    <button class="button button-dark full-button" type="submit" @disabled($vacantRooms->isEmpty())>Setujui & aktifkan akun <span>→</span></button>
                    @if ($vacantRooms->isEmpty())<small class="muted">Tambahkan kamar kosong sebelum menyetujui pendaftar.</small>@endif
                </form>
            </article>
        @empty
            <div class="empty-state"><p>Pendaftar dari Google akan muncul di sini untuk dilengkapi nomor WhatsApp dan penempatan kamarnya.</p></div>
        @endforelse
    </section>
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">PENGHUNI BARU</span><h2>Catat penghuni</h2></div></div>
        <form method="POST" action="{{ route('warden.residents.store') }}" class="stack-form">@csrf
            <label>Nama lengkap<input name="name" value="{{ old('name') }}" required maxlength="255"></label>
            <label>Email akun Google<input type="email" name="email" value="{{ old('email') }}" required maxlength="255"><small>Email ini digunakan untuk login penghuni.</small></label>
            <label>Nomor WhatsApp<input name="phone" value="{{ old('phone') }}" required maxlength="30" placeholder="08xxxxxxxxxx"></label>
            <label>Pilih kamar<select name="room_id" required><option value="">Pilih kamar kosong</option>@foreach ($vacantRooms as $room)<option value="{{ $room->id }}" @selected(old('room_id') == $room->id)>{{ $room->name }} · {{ $room->type }} · Rp {{ number_format($room->monthly_price, 0, ',', '.') }}/bln</option>@endforeach</select></label>
            <button class="button button-dark full-button" type="submit" @disabled($vacantRooms->isEmpty())>Simpan penghuni <span>→</span></button>
        </form>
    </section>
    <section class="panel"><div class="panel-heading"><div><span class="eyebrow">DAFTAR PENGHUNI</span><h2>{{ $residents->count() }} akun penghuni</h2></div></div>
        @forelse ($residents as $resident)<div class="resident-row"><div class="resident-avatar">{{ mb_substr($resident->name, 0, 1) }}</div><div class="resident-info"><strong>{{ $resident->name }}</strong><small>{{ $resident->email }} · {{ $resident->phone }}</small></div><div class="resident-room">{{ $resident->room?->name ?? 'Belum ada kamar' }}</div><form class="resident-status-form" method="POST" action="{{ route('warden.residents.status', $resident) }}">@csrf @method('PATCH')<select name="status" aria-label="Status akun {{ $resident->name }}"><option value="active" @selected($resident->is_active)>Aktif</option><option value="inactive" @selected(!$resident->is_active)>Nonaktif</option></select><button class="small-button" type="submit">Simpan</button></form><div class="resident-row-tools"><a class="remind-link" href="{{ route('warden.reminders', $resident) }}" title="Ingatkan lewat WhatsApp">WA ↗</a><details class="resident-edit-drawer"><summary class="small-button edit-toggle" title="Edit penghuni">Edit</summary><form method="POST" action="{{ route('warden.residents.update', $resident) }}" class="stack-form resident-edit-form">@csrf @method('PATCH')<label>WhatsApp<input name="phone" value="{{ $resident->phone }}" required maxlength="30"></label><label>Pindah ke kamar kosong<select name="room_id"><option value="">-- Tetap di kamar ini --</option>@foreach ($vacantRooms as $vRoom)<option value="{{ $vRoom->id }}">{{ $vRoom->name }} ({{ $vRoom->type }})</option>@endforeach</select></label><button class="small-button" type="submit">Perbarui data</button></form></details><form method="POST" action="{{ route('warden.residents.destroy', $resident) }}" onsubmit="return confirm('Hapus data penghuni ini? Data dengan tagihan tidak dapat dihapus.')">@csrf @method('DELETE')<button class="small-button delete-button" type="submit">Hapus</button></form></div></div>@empty<div class="empty-state"><p>Data penghuni akan tampil di sini setelah dicatat.</p></div>@endforelse
    </section>
</div>
<section class="panel property-gallery-management">
    <div class="panel-heading"><div><span class="eyebrow">FOTO KOST</span><h2>Galeri halaman depan</h2><p>Petugas dapat mengganti foto yang tampil di halaman depan. Maksimal 6 foto.</p></div><span class="property-photo-count">{{ $propertyPhotos->count() }}/6 foto</span></div>
    @if ($propertyPhotos->count() < 6)
        <form class="property-photo-upload" method="POST" action="{{ route('warden.property-photos.store') }}" enctype="multipart/form-data">
            @csrf
            <label>Tambah foto kost<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required><small>Pilih satu atau beberapa foto · JPG, PNG, WEBP · Maks. 5 MB per foto · Sisa {{ 6 - $propertyPhotos->count() }} slot</small></label>
            <button class="button button-dark" type="submit">Unggah foto <span>↑</span></button>
        </form>
    @else
        <p class="property-photo-limit">Galeri sudah penuh. Hapus foto yang tidak digunakan untuk menambahkan foto baru.</p>
    @endif
    @if ($propertyPhotos->isNotEmpty())
        <div class="property-photo-grid">
            @foreach ($propertyPhotos as $photo)
                <article class="property-photo-card">
                    <img src="{{ asset('storage/'.$photo->path) }}" alt="Foto Kos Griya Widya 2">
                    <form method="POST" action="{{ route('warden.property-photos.destroy', $photo) }}" onsubmit="return confirm('Hapus foto ini dari halaman depan?')">
                        @csrf
                        @method('DELETE')
                        <button class="property-photo-delete" type="submit" aria-label="Hapus foto">Hapus foto</button>
                    </form>
                </article>
            @endforeach
        </div>
    @else
        <div class="empty-state"><p>Belum ada foto kost. Unggah foto untuk mengganti ilustrasi halaman depan.</p></div>
    @endif
</section>
<section class="panel">
    <div class="panel-heading"><div><span class="eyebrow">FOTO KAMAR</span><h2>Ganti foto kamar</h2><p>Foto terbaru akan ditampilkan pada katalog kamar publik.</p></div></div>
    @if ($rooms->isEmpty())
        <div class="empty-state"><p>Data kamar belum ditambahkan.</p></div>
    @else
        <div class="dashboard-room-grid">
            @foreach ($rooms as $room)
                <article class="dashboard-room-card">
                    <div class="dashboard-room-photo">
                        @if ($room->photo_path)
                            <img src="{{ asset('storage/'.$room->photo_path) }}" alt="Foto {{ $room->name }}">
                        @else
                            <span class="dashboard-room-placeholder">⌂</span>
                            <span class="dashboard-photo-note">Foto belum diunggah</span>
                        @endif
                    </div>
                    <div class="dashboard-room-info"><div><strong>{{ $room->name }}</strong><span>{{ $room->type }} · {{ $room->size ?? 'Ukuran belum diatur' }}</span></div></div>
                    <form class="stack-form dashboard-room-photo-form" method="POST" action="{{ route('warden.rooms.photo.update', $room) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <label>Unggah foto pengganti<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required><small>JPG, PNG, WEBP · Maks. 5 MB</small></label>
                        <button class="small-button" type="submit">Ganti foto</button>
                    </form>
                </article>
            @endforeach
        </div>
    @endif
</section>
<section class="panel room-management"><div class="panel-heading"><div><span class="eyebrow">STATUS HUNIAN</span><h2>Status kamar</h2></div><span class="muted">{{ $rooms->count() }} kamar terdata</span></div>
    @if ($rooms->isEmpty())<div class="empty-state"><p>Tambahkan data kamar untuk mulai mengelola ketersediaan.</p></div>@else<div class="room-list">@foreach ($rooms as $room)<div class="room-row"><div><strong>{{ $room->name }}</strong><small>{{ $room->type }} · {{ $room->size ?? 'Ukuran belum diatur' }} · Rp {{ number_format($room->monthly_price, 0, ',', '.') }}/bln</small></div>@if ($room->tenant)<span class="resident-tag">{{ $room->tenant->name }}</span>@endif<div class="room-row-actions"><form method="POST" action="{{ route('warden.rooms.update', $room) }}">@csrf @method('PATCH')<select name="status" aria-label="Status {{ $room->name }}"><option value="occupied" @selected($room->status === 'occupied')>Terisi</option><option value="vacant" @selected($room->status === 'vacant')>Kosong</option></select><button class="small-button" type="submit">Simpan</button></form><details class="room-edit-drawer"><summary class="small-button edit-toggle" title="Edit rincian kamar">Edit</summary><form method="POST" action="{{ route('warden.rooms.update', $room) }}" class="stack-form room-edit-form">@csrf @method('PATCH')<input type="hidden" name="status" value="{{ $room->status }}"><label>Nama kamar<input name="name" value="{{ $room->name }}" required maxlength="50"></label><label>Tipe kamar<select name="type"><option value="Standard" @selected($room->type === 'Standard')>Standard (Rp 700.000)</option><option value="Ekonomis" @selected($room->type === 'Ekonomis')>Ekonomis (Rp 575.000)</option><option value="Kamar mandi dalam" @selected($room->type === 'Kamar mandi dalam')>Kamar mandi dalam (Rp 700.000)</option></select></label><label>Ukuran kamar<input name="size" value="{{ $room->size }}" maxlength="50" placeholder="Contoh: 3 x 3 m"></label><button class="small-button" type="submit">Simpan rincian</button></form></details><form method="POST" action="{{ route('warden.rooms.destroy', $room) }}" onsubmit="return confirm('Hapus data kamar {{ $room->name }}?')">@csrf @method('DELETE')<button class="small-button delete-button" type="submit" @disabled($room->status === 'occupied' || $room->tenant_id !== null)>Hapus</button></form></div></div>@endforeach</div>@endif
</section>
@endsection
