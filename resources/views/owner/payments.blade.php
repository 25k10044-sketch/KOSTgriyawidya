@extends('layouts.app')

@section('title', 'Arsip pembayaran — Kos Griya Widya 2')

@section('content')
<div class="page-heading"><div><span class="eyebrow">ARSIP PEMBAYARAN</span><h1>Bukti transfer penghuni</h1><p>Riwayat bukti pembayaran yang diunggah dan keputusan verifikasinya.</p></div><a class="button button-outline" href="{{ route('dashboard') }}">← Dashboard</a></div>
<div class="payment-verification-warning"><strong>Pemeriksaan keamanan wajib:</strong> cocokkan bukti dengan rekening tujuan, nama pengirim, nominal, tanggal, dan mutasi rekening bank. Bukti berkas atau hash tidak dapat membuktikan transfer asli secara otomatis.</div>
<section class="panel"><div class="panel-heading"><div><span class="eyebrow">RIWAYAT</span><h2>{{ $proofs->total() }} bukti pembayaran</h2></div></div>
    @if ($proofs->isEmpty())<div class="empty-state"><span>✓</span><h3>Arsip masih kosong</h3><p>Bukti dari penghuni akan tersimpan di sini.</p></div>@else
    <div class="table-wrap"><table><thead><tr><th>Penghuni</th><th>Bulan tagihan</th><th>Nominal</th><th>Diunggah</th><th>Status bukti</th><th>Ditinjau oleh</th><th>Pemeriksaan</th></tr></thead><tbody>
    @foreach ($proofs as $proof)
    <tr>
        <td><strong>{{ $proof->bill->tenant->name }}</strong><small>{{ $proof->bill->tenant->email }}</small></td>
        <td>{{ $proof->bill->billing_month->translatedFormat('F Y') }}</td>
        <td>Rp {{ number_format($proof->bill->amount, 0, ',', '.') }}</td>
        <td>{{ $proof->created_at->format('d/m/Y H:i') }}</td>
        <td>
            <span class="status status-{{ $proof->status }}">{{ ['pending' => 'Menunggu', 'approved' => 'Diterima', 'rejected' => 'Ditolak'][$proof->status] ?? $proof->status }}</span>
            @if ($proof->review_note)<small>{{ $proof->review_note }}</small>@endif
        </td>
        <td>{{ $proof->verifier?->name ?? 'Belum ditinjau' }}</td>
        <td>
            <a class="table-link" href="{{ route('proof.show', $proof) }}" target="_blank" rel="noopener">Lihat bukti ↗</a>
            @if ($proof->status === 'pending')
            <form class="owner-review-form" method="POST" action="{{ route('owner.payments.review', $proof) }}">
                @csrf
                @method('PATCH')
                <label class="owner-checklist"><input type="checkbox" name="verified_manually" value="1" required> Sudah cocokkan nama, nominal, tanggal, dan rekening tujuan.</label>
                <input name="review_note" placeholder="Catatan pemeriksaan" maxlength="1000">
                <div class="owner-review-actions">
                    <button name="decision" value="approved" class="approve-button">Diterima</button>
                    <button name="decision" value="rejected" class="reject-button">Ditolak / palsu</button>
                </div>
            </form>
            @endif
            @if ($proof->sha256)
            <small class="proof-hash">SHA-256: {{ substr($proof->sha256, 0, 16) }}…</small>
            @endif
        </td>
    </tr>
    @endforeach
    </tbody></table></div><div class="pagination">{{ $proofs->links() }}</div>@endif
</section>
@endsection
