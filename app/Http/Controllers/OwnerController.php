<?php

namespace App\Http\Controllers;

use App\Models\PaymentProof;
use App\Models\ResidentMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OwnerController extends Controller
{
    public function payments(): View
    {
        return view('owner.payments', [
            'proofs' => PaymentProof::with(['bill.tenant', 'verifier'])->latest()->paginate(30),
        ]);
    }

    public function reviewPayment(Request $request, PaymentProof $proof): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
            'verified_manually' => ['required', 'accepted'],
        ], [
            'verified_manually.accepted' => 'Konfirmasi bahwa bukti telah diperiksa secara manual sebelum menyetujui atau menolak.',
        ]);

        DB::transaction(function () use ($request, $proof, $data): void {
            $proof = PaymentProof::with('bill')->whereKey($proof->id)->lockForUpdate()->firstOrFail();
            abort_unless($proof->status === 'pending', 422, 'Bukti pembayaran ini sudah ditinjau.');

            $proof->update([
                'status' => $data['decision'],
                'verified_by' => $request->user()->id,
                'review_note' => $data['review_note'] ?? null,
            ]);

            if ($data['decision'] === 'approved') {
                $proof->bill->update(['status' => 'paid']);
                $title = 'Pembayaran dikonfirmasi';
                $body = 'Pembayaran bulan '.$proof->bill->billing_month->translatedFormat('F Y').' telah diverifikasi dan diterima.';
            } else {
                $proof->bill->update(['status' => 'unpaid']);
                $title = 'Bukti pembayaran perlu diunggah ulang';
                $body = $data['review_note'] ?: 'Bukti pembayaran belum dapat diverifikasi. Silakan unggah ulang bukti yang jelas.';
            }

            ResidentMessage::create([
                'user_id' => $proof->bill->tenant_id,
                'title' => $title,
                'body' => $body,
            ]);
        });

        return back()->with('success', 'Verifikasi bukti berhasil disimpan dan dicatat pada riwayat pembayaran.');
    }
}
