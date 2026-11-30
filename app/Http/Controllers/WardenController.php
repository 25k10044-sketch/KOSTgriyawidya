<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\PaymentProof;
use App\Models\PropertyPhoto;
use App\Models\ResidentMessage;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WardenController extends Controller
{
    public function residents(): View
    {
        return view('warden.residents', [
            'residents' => User::where('role', 'tenant')->where('registration_status', User::REGISTRATION_APPROVED)->with('room')->orderBy('name')->get(),
            'pendingRegistrations' => User::where('role', 'tenant')->where('registration_status', User::REGISTRATION_PENDING)->orderBy('created_at')->get(),
            'vacantRooms' => Room::where('status', 'vacant')->orderBy('name')->get(),
            'rooms' => Room::with('tenant')->orderBy('name')->get(),
            'propertyPhotos' => PropertyPhoto::latest()->get(),
        ]);
    }

    public function storePhotos(Request $request): RedirectResponse
    {
        $remainingSlots = 6 - PropertyPhoto::count();

        $data = $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.$remainingSlots],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'photos.max' => 'Galeri kost hanya dapat menampilkan maksimal 6 foto.',
        ]);

        foreach ($data['photos'] as $photo) {
            $path = $photo->store('property-photos', 'public');
            if (! $path) {
                abort(500, 'Foto kost gagal disimpan.');
            }

            PropertyPhoto::create([
                'path' => $path,
            ]);
        }

        return back()->with('success', 'Foto kost berhasil ditambahkan ke galeri halaman publik.');
    }

    public function destroyPhoto(PropertyPhoto $propertyPhoto): RedirectResponse
    {
        if (! Storage::disk('public')->delete($propertyPhoto->path)) {
            abort(500, 'Foto kost gagal dihapus dari penyimpanan.');
        }

        $propertyPhoto->delete();

        return back()->with('success', 'Foto kost berhasil dihapus.');
    }

    public function approveRegistration(Request $request, User $resident): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s()-]{8,30}$/'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
        ]);

        DB::transaction(function () use ($resident, $data): void {
            $resident = User::whereKey($resident->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $resident->role === 'tenant' && $resident->registration_status === User::REGISTRATION_PENDING,
                422,
                'Pendaftar ini sudah diproses atau tidak valid.',
            );

            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            abort_unless($room->status === 'vacant' && $room->tenant_id === null, 422, 'Kamar sudah tidak tersedia. Pilih kamar kosong lainnya.');

            $resident->update([
                'phone' => $data['phone'],
                'is_active' => true,
                'registration_status' => User::REGISTRATION_APPROVED,
            ]);
            $room->update(['status' => 'occupied', 'tenant_id' => $resident->id]);
        });

        return back()->with('success', 'Pendaftar disetujui. Penghuni sekarang dapat masuk menggunakan akun terdaftar.');
    }

    public function updateResidentStatus(Request $request, User $resident): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        abort_unless(
            $resident->role === 'tenant' && $resident->registration_status === User::REGISTRATION_APPROVED,
            404,
        );

        $resident->update(['is_active' => $data['status'] === 'active']);

        return back()->with('success', 'Status penghuni berhasil diperbarui.');
    }

    public function updateResident(Request $request, User $resident): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s()-]{8,30}$/'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
        ]);

        DB::transaction(function () use ($resident, $data): void {
            $resident = User::whereKey($resident->id)->lockForUpdate()->firstOrFail();
            abort_unless($resident->role === 'tenant', 404);

            $resident->update(['phone' => $data['phone']]);

            if (! empty($data['room_id'])) {
                $targetRoom = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
                $currentRoom = Room::where('tenant_id', $resident->id)->lockForUpdate()->first();

                if (! $currentRoom || $currentRoom->id !== $targetRoom->id) {
                    abort_unless($targetRoom->status === 'vacant' && $targetRoom->tenant_id === null, 422, 'Kamar tujuan sudah terisi. Pilih kamar kosong.');

                    if ($currentRoom) {
                        $currentRoom->update(['status' => 'vacant', 'tenant_id' => null]);
                    }
                    $targetRoom->update(['status' => 'occupied', 'tenant_id' => $resident->id]);
                }
            }
        });

        return back()->with('success', 'Data penghuni berhasil diperbarui.');
    }

    public function destroyResident(User $resident): RedirectResponse
    {
        $hasBills = DB::transaction(function () use ($resident): bool {
            $resident = User::whereKey($resident->id)->lockForUpdate()->firstOrFail();
            abort_unless($resident->role === 'tenant', 404);

            $room = Room::where('tenant_id', $resident->id)->lockForUpdate()->first();

            if ($resident->bills()->exists()) {
                return true;
            }

            if ($room) {
                $room->update(['tenant_id' => null, 'status' => 'vacant']);
            }

            $resident->delete();

            return false;
        });

        if ($hasBills) {
            return back()->withErrors([
                'resident' => 'Penghuni tidak dapat dihapus karena masih memiliki tagihan atau riwayat pembayaran.',
            ]);
        }

        return back()->with('success', 'Data penghuni berhasil dihapus.');
    }

    public function storeResident(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s()-]{8,30}$/'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
        ]);

        DB::transaction(function () use ($data): void {
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            abort_unless($room->status === 'vacant' && $room->tenant_id === null, 422, 'Kamar sudah tidak tersedia.');

            $tenant = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Str::password(),
                'role' => 'tenant',
                'is_active' => true,
                'registration_status' => User::REGISTRATION_APPROVED,
            ]);

            $room->update(['status' => 'occupied', 'tenant_id' => $tenant->id]);
        });

        return back()->with('success', 'Penghuni berhasil dicatat. Minta penghuni masuk dengan email Google: '.$data['email']);
    }

    public function storeRoom(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:rooms,name'],
            'type' => ['required', Rule::in(['Standard', 'Ekonomis', 'Kamar mandi dalam'])],
            'size' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['occupied', 'vacant'])],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $prices = ['Standard' => 700000, 'Ekonomis' => 575000, 'Kamar mandi dalam' => 700000];

        Room::create([
            'name' => $data['name'],
            'type' => $data['type'],
            'size' => $data['size'] ?? null,
            'status' => $data['status'],
            'monthly_price' => $prices[$data['type']],
            'photo_path' => isset($data['photo']) ? $data['photo']->store('rooms', 'public') : null,
        ]);

        return back()->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function updateRoom(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['occupied', 'vacant'])],
            'name' => ['nullable', 'string', 'max:50', Rule::unique('rooms', 'name')->ignore($room->id)],
            'type' => ['nullable', Rule::in(['Standard', 'Ekonomis', 'Kamar mandi dalam'])],
            'size' => ['nullable', 'string', 'max:50'],
        ]);
        $prices = ['Standard' => 700000, 'Ekonomis' => 575000, 'Kamar mandi dalam' => 700000];

        DB::transaction(function () use ($room, $data, $prices): void {
            $room = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();

            $updates = ['status' => $data['status']];
            if (! empty($data['name'])) {
                $updates['name'] = $data['name'];
            }
            if (! empty($data['type'])) {
                $updates['type'] = $data['type'];
                $updates['monthly_price'] = $prices[$data['type']];
            }
            if (array_key_exists('size', $data)) {
                $updates['size'] = $data['size'];
            }

            if ($data['status'] === 'vacant' && $room->tenant) {
                $room->tenant->update(['is_active' => false]);
                $updates['tenant_id'] = null;
                $updates['status'] = 'vacant';
            }

            $room->update($updates);
        });

        return back()->with('success', 'Status kamar berhasil diperbarui.');
    }

    public function destroyRoom(Room $room): RedirectResponse
    {
        $isOccupied = DB::transaction(function () use ($room): bool {
            $room = Room::whereKey($room->id)->lockForUpdate()->firstOrFail();

            if ($room->status === 'occupied' || $room->tenant_id !== null) {
                return true;
            }

            if ($room->photo_path && Storage::disk('public')->exists($room->photo_path)
                && ! Storage::disk('public')->delete($room->photo_path)) {
                abort(500, 'Foto kamar gagal dihapus dari penyimpanan.');
            }

            $room->delete();

            return false;
        });

        if ($isOccupied) {
            return back()->withErrors([
                'room' => 'Kamar yang masih terisi tidak dapat dihapus. Kosongkan kamar terlebih dahulu.',
            ]);
        }

        return back()->with('success', 'Data kamar berhasil dihapus.');
    }

    public function updateRoomPhoto(Request $request, Room $room): RedirectResponse
    {
        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $previousPhotoPath = $room->photo_path;
        $newPhotoPath = $data['photo']->store('rooms', 'public');
        if (! $newPhotoPath) {
            abort(500, 'Foto kamar gagal disimpan.');
        }

        $room->update([
            'photo_path' => $newPhotoPath,
        ]);

        if ($previousPhotoPath && Storage::disk('public')->exists($previousPhotoPath)
            && ! Storage::disk('public')->delete($previousPhotoPath)) {
            abort(500, 'Foto kamar lama gagal dihapus dari penyimpanan.');
        }

        return back()->with('success', 'Foto kamar berhasil diperbarui.');
    }

    public function bills(): View
    {
        return view('warden.bills', [
            'bills' => Bill::with(['tenant.room', 'proofs' => fn ($query) => $query->latest()])
                ->latest('billing_month')->latest()->paginate(25),
            'unpaidCount' => Bill::whereIn('status', ['unpaid', 'pending'])->count(),
            'pendingProofs' => PaymentProof::where('status', 'pending')->count(),
        ]);
    }

    public function generateBills(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'billing_month' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'],
        ]);
        $month = $data['billing_month'].'-01';
        $created = 0;

        DB::transaction(function () use ($month, $data, &$created): void {
            $rooms = Room::with('tenant')
                ->where('status', 'occupied')
                ->whereNotNull('tenant_id')
                ->lockForUpdate()
                ->get();

            foreach ($rooms as $room) {
                if (! $room->tenant?->is_active) {
                    continue;
                }

                $alreadyExists = Bill::where('tenant_id', $room->tenant_id)
                    ->whereDate('billing_month', $month)
                    ->exists();

                if ($alreadyExists) {
                    continue;
                }

                Bill::create([
                    'tenant_id' => $room->tenant_id,
                    'billing_month' => $month,
                    'amount' => $room->monthly_price,
                    'due_date' => $data['due_date'],
                    'status' => 'unpaid',
                ]);
                $created++;
            }
        });

        return back()->with('success', $created.' tagihan baru berhasil dibuat. Tagihan yang sudah ada tidak digandakan.');
    }

    public function updateBillStatus(Request $request, Bill $bill): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['unpaid', 'paid'])],
        ]);

        DB::transaction(function () use ($bill, $data): void {
            $bill = Bill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            abort_unless(
                $bill->status !== 'pending' && ! $bill->proofs()->where('status', 'pending')->exists(),
                422,
                'Tinjau bukti pembayaran yang menunggu sebelum mengubah status tagihan.',
            );

            $bill->update(['status' => $data['status']]);
        });

        return back()->with('success', 'Status pembayaran berhasil diperbarui.');
    }

    public function reviewPayment(Request $request, PaymentProof $proof): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['nullable', 'string', 'max:1000'],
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
                $body = 'Pembayaran bulan '. $proof->bill->billing_month->translatedFormat('F Y').' telah diterima.';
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

        return back()->with('success', 'Keputusan pembayaran berhasil disimpan dan penghuni telah diberi notifikasi.');
    }

    public function reminder(User $tenant): RedirectResponse
    {
        abort_unless($tenant->role === 'tenant' && $tenant->is_active, 404);

        $number = preg_replace('/\D+/', '', (string) $tenant->phone);
        abort_unless($number, 422, 'Nomor WhatsApp penghuni belum dicatat.');

        if (str_starts_with($number, '0')) {
            $number = '62'.substr($number, 1);
        } elseif (! str_starts_with($number, '62')) {
            $number = '62'.$number;
        }

        $unpaid = $tenant->bills()->whereIn('status', ['unpaid', 'pending'])->orderBy('billing_month')->get();
        abort_if($unpaid->isEmpty(), 422, 'Penghuni ini tidak memiliki tagihan yang belum lunas.');

        $monthList = $unpaid->map(fn (Bill $bill) => $bill->billing_month->translatedFormat('F Y'))->implode(', ');
        $text = 'Halo '.$tenant->name.', pengingat pembayaran kos untuk bulan '.$monthList.'. Jika sudah transfer, silakan unggah bukti pembayaran di akun penghuni. Terima kasih.';

        return redirect()->away('https://wa.me/'.$number.'?text='.urlencode($text));
    }
}
