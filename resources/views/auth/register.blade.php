@extends('layouts.app')

@section('title', 'Daftar — Kos Griya Widya 2')

@section('content')
<section class="login-layout">
    <div class="login-intro"><span class="eyebrow">PENDAFTARAN PENGHUNI</span><h1>Buat akun<br>penghuni.</h1><p>Isi data diri dan tunggu verifikasi dari Warden sebelum masuk.</p><a class="text-link" href="{{ route('login') }}">← Kembali ke halaman masuk</a></div>
    <div class="login-card"><div class="login-card-mark">G</div><h2>Daftar penghuni</h2><p>Daftar dengan Google atau isi formulir menggunakan email.</p>
        <div class="google-actions">
            <a class="button google-button google-register-button" href="{{ route('google.redirect', ['intent' => 'register']) }}"><span class="google-g">G</span> Daftar dengan Google <span>+</span></a>
        </div>
        <p class="registration-note">Semua pendaftar menunggu Warden melengkapi nomor WhatsApp dan memilih kamar sebelum akun dapat digunakan.</p>
        <div class="divider"><span>Atau daftar dengan email</span></div>
        <form method="POST" action="{{ route('register.store') }}" class="stack-form">@csrf
            <label>Nama lengkap<input type="text" name="name" value="{{ old('name') }}" autocomplete="name" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="new-password" required></label>
            <label>Konfirmasi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
            <button class="button button-dark full-button" type="submit">Daftar dan tunggu verifikasi <span>→</span></button>
        </form>
        <div class="login-note">Sudah punya akun? <a class="text-link" href="{{ route('login') }}">Silakan masuk</a>.</div>
    </div>
</section>
@endsection
