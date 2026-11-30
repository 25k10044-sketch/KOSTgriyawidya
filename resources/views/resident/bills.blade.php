@extends('layouts.app')

@section('title', 'Tagihan saya — Kos Griya Widya 2')

@section('content')
<div class="page-heading"><div><span class="eyebrow">PORTAL PENGHUNI</span><h1>Halo, {{ auth()->user()->name }}.</h1><p>Informasi pembayaran kosmu ada di sini.</p></div><span class="date-pill">{{ $room?->name ?? 'Penghuni aktif' }}</span></div>
@if ($messages->isNotEmpty())<section class="notice-list">@foreach ($messages as $message)<article class="notice-card"><span>✦</span><div><strong>{{ $message->title }}</strong><p>{{ $message->body }}</p><small>{{ $message->created_at->diffForHumans() }}</small></div></article>@endforeach</section>@endif
@if (config('kost.payment_bank') && config('kost.payment_account_number') && config('kost.payment_account_holder'))
<section class="panel payment-destination" aria-labelledby="payment-destination-title">
    <div class="payment-destination-heading">
        <div class="payment-bank-lockup">
            <span class="payment-bank-mark" aria-hidden="true">{{ config('kost.payment_bank') }}</span>
            <div><span class="eyebrow">REKENING TUJUAN</span><h2 id="payment-destination-title">Transfer pembayaran kos</h2></div>
        </div>
    </div>
    <div class="payment-account-card">
        <div class="payment-account-card-heading"><span>NO. REKENING</span><span class="payment-bank-label">{{ config('kost.payment_bank') }}</span></div>
        <strong class="payment-account-number">{{ config('kost.payment_account_number') }}</strong>
        <div class="payment-account-divider"></div>
        <div class="payment-account-holder"><span>ATAS NAMA</span><strong>{{ config('kost.payment_account_holder') }}</strong></div>
    </div>
    <div class="payment-destination-instruction"><span aria-hidden="true">i</span><p>Setelah transfer, unggah bukti pembayaran pada tagihan bulan terkait.</p></div>
</section>
@endif
<section class="panel"><div class="panel-heading"><div><span class="eyebrow">TAGIHAN & PEMBAYARAN</span><h2>Riwayat tagihan</h2></div><span class="included-note">Air & listrik termasuk</span></div>
    @if ($bills->isEmpty())<div class="empty-state"><span>⌁</span><h3>Belum ada tagihan</h3><p>Pak Prayit perlu membuat tagihan bulanan terlebih dahulu. Setelah tagihan muncul di sini, kamu bisa mengunggah bukti transfer pada tagihan tersebut.</p></div>@else
    <div class="bill-list">@foreach ($bills as $bill)@php($proof = $bill->proofs->first())@php($hasPendingProof = $bill->proofs->contains('status', 'pending'))@php($hasApprovedProof = $bill->proofs->contains('status', 'approved'))@php($canUploadProof = $bill->status !== 'pending' && !$hasPendingProof && ($bill->status !== 'paid' || !$hasApprovedProof))
        <article class="bill-card"><div class="bill-month"><span>{{ $bill->billing_month->format('Y') }}</span><strong>{{ $bill->billing_month->translatedFormat('F') }}</strong></div><div class="bill-details"><span>Tagihan kos · jatuh tempo {{ $bill->due_date->format('d M Y') }}</span><strong>Rp {{ number_format($bill->amount, 0, ',', '.') }}</strong><small>Air dan listrik sudah termasuk.</small></div><div class="bill-action"><span class="status status-{{ $bill->status }}">{{ ['paid' => 'Lunas', 'pending' => 'Menunggu verifikasi', 'unpaid' => 'Belum bayar'][$bill->status] ?? $bill->status }}</span>@if ($proof)<a class="table-link" href="{{ route('proof.show', $proof) }}" target="_blank">Lihat bukti ↗</a>@if ($proof->status === 'rejected')<small class="rejection-note">{{ $proof->review_note ?: 'Silakan unggah ulang bukti yang jelas.' }}</small>@endif @endif @if ($canUploadProof)<form method="POST" action="{{ route('resident.proofs.store', $bill) }}" enctype="multipart/form-data">@csrf<label class="upload-button">Pilih foto struk pembayaran<input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required></label><small>JPG, PNG, atau WEBP · Maks. 5 MB</small><button class="button button-dark full-button" type="submit">Kirim bukti pembayaran</button></form>@endif</div></article>
    @endforeach</div>@endif
</section>
<p class="privacy-note">Bukti transfer hanya dapat dilihat olehmu, Pak Prayit, dan pemilik kos.</p>
@endsection
