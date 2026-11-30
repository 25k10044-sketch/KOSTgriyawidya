<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\PaymentProof;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ResidentController extends Controller
{
    public function bills(Request $request): View
    {
        $user = $request->user();
        $user->messages()->whereNull('read_at')->update(['read_at' => now()]);

        return view('resident.bills', [
            'bills' => $user->bills()->with(['proofs' => fn ($query) => $query->latest()])->latest('billing_month')->get(),
            'messages' => $user->messages()->limit(5)->get(),
            'room' => $user->room,
        ]);
    }

    public function uploadProof(Request $request, Bill $bill): RedirectResponse
    {
        abort_unless($bill->tenant_id === $request->user()->id, 404);

        $data = $request->validate(['proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']]);

        DB::transaction(function () use ($bill, $data): void {
            $bill = Bill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            abort_unless($bill->tenant_id === auth()->id(), 404);
            $hasPendingProof = $bill->proofs()->where('status', 'pending')->exists();
            $hasApprovedProof = $bill->proofs()->where('status', 'approved')->exists();
            abort_unless(
                $bill->status !== 'pending'
                    && ! $hasPendingProof
                    && ! ($bill->status === 'paid' && $hasApprovedProof),
                422,
                'Bukti sebelumnya sedang ditinjau atau pembayaran sudah memiliki bukti yang disetujui.',
            );
            $path = $data['proof']->store('payment-proofs', 'local');

            PaymentProof::create([
                'bill_id' => $bill->id,
                'file_path' => $path,
                'original_name' => $data['proof']->getClientOriginalName(),
                'mime_type' => $data['proof']->getMimeType(),
                'file_size' => $data['proof']->getSize(),
                'sha256' => hash_file('sha256', $data['proof']->getRealPath()) ?: null,
                'status' => 'pending',
            ]);
            $bill->update(['status' => 'pending']);
        });

        return back()->with('success', 'Bukti transfer berhasil dikirim dan menunggu verifikasi Pak Prayit.');
    }

    public function showProof(Request $request, PaymentProof $proof)
    {
        abort_unless(in_array($request->user()->role, ['owner', 'warden'], true)
            || $proof->bill()->where('tenant_id', $request->user()->id)->exists(), 403);

        abort_unless(Storage::disk('local')->exists($proof->file_path), 404, 'Berkas bukti pembayaran tidak ditemukan.');

        return Storage::disk('local')->response($proof->file_path);
    }
}
