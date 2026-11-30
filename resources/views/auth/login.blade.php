@extends('layouts.app')

@section('title', 'Masuk — Kos Griya Widya 2')

@section('content')
<section class="login-layout">
    <div class="login-intro"><span class="eyebrow">PORTAL PENGHUNI & PENGELOLA</span><h1>Selamat datang<br>kembali.</h1><p>Kelola pembayaran dan informasi kos dalam satu tempat.</p><a class="text-link" href="{{ route('home') }}">← Kembali ke halaman utama</a></div>
    <div class="login-card"><div class="login-card-mark">G</div><h2>Masuk</h2><p>Silakan masuk dengan akun yang sudah terdaftar.</p>
        <div class="google-actions">
            <a class="button google-button" href="{{ route('google.redirect', ['intent' => 'login']) }}"><span class="google-g">G</span> Masuk dengan Google <span>↗</span></a>
        </div>
        <div class="divider"><span>Masuk dengan email</span></div>
        <form method="POST" action="{{ route('login.store') }}" class="stack-form">@csrf
            <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required></label>
            <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
            <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button class="button button-dark full-button" type="submit">Masuk <span>→</span></button>
        </form>
        <div class="login-note">Belum punya akun? <a class="text-link" href="{{ route('register') }}">Daftar terlebih dahulu</a>.</div>
    </div>
</section>
@endsection
