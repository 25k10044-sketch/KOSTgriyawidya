<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\PaymentProof;
use App\Models\PropertyPhoto;
use App\Models\ResidentMessage;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class KostWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_shows_room_catalog_and_house_rules(): void
    {
        Config::set('kost.whatsapp_number', null);

        $this->get('/')
            ->assertOk()
            ->assertSee('Standard')
            ->assertSee('Rp 575.000')
            ->assertSee('<p>Kamar berukuran 3 × 3 m dan berada di area luar.</p>', false)
            ->assertSee('<p>Kamar berukuran 2 × 2 m dengan konsep ringkas.</p>', false)
            ->assertDontSee('Kamar luar dengan kasur, bantal, meja belajar, kursi, dan lemari.')
            ->assertSee('<li><span>⌂</span> Kamar mandi pribadi</li>', false)
            ->assertDontSee('room-plan-label', false)
            ->assertDontSee('TIPE 02')
            ->assertSee('Jam malam pukul 22.00 WIB')
            ->assertSee('Menu navigasi')
            ->assertSee('Tipe kamar')
            ->assertSee('Fasilitas')
            ->assertSee('Aturan & lokasi', false)
            ->assertSee('Masuk penghuni')
            ->assertSee('Tanyakan kamar ini')
            ->assertSee('Per bulan');
    }

    public function test_public_map_stays_unconfigured_when_coordinates_are_blank_or_invalid(): void
    {
        Config::set('kost.map_latitude', '');
        Config::set('kost.map_longitude', '');

        $this->get('/')
            ->assertOk()
            ->assertSee('Lokasi peta akan ditampilkan setelah koordinat diatur.')
            ->assertDontSee('openstreetmap.org/export/embed.html');

        Config::set('kost.map_latitude', '999');
        Config::set('kost.map_longitude', '110');

        $this->get('/')->assertDontSee('openstreetmap.org/export/embed.html');
    }

    public function test_public_map_uses_valid_configured_coordinates(): void
    {
        Config::set('kost.map_latitude', '-7.025');
        Config::set('kost.map_longitude', '110.405');

        $this->get('/')
            ->assertOk()
            ->assertSee('openstreetmap.org/export/embed.html', false)
            ->assertSee('marker=-7.025%2C110.405', false);
    }

    public function test_google_callback_redirects_with_helpful_message_when_oauth_state_is_missing(): void
    {
        $this->get(route('google.callback', ['code' => 'fake-code', 'state' => 'missing-session-state']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_google_callback_logs_in_an_existing_active_tenant(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'email' => 'resident@example.test',
            'google_id' => null,
            'is_active' => true,
        ]);
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-resident-123',
            'name' => $tenant->name,
            'email' => $tenant->email,
            'verified_email' => true,
        ]));

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($tenant);
        $this->assertSame('google-resident-123', $tenant->fresh()->google_id);
    }

    public function test_login_page_links_to_registration_without_showing_registration_fields(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee('Belum punya akun?')
            ->assertSee(route('register'))
            ->assertDontSee('Nama lengkap')
            ->assertDontSee('Daftar dengan Google');
    }

    public function test_registration_page_offers_google_and_email_registration(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar dengan Google')
            ->assertSee('Nama lengkap')
            ->assertSee('Konfirmasi kata sandi')
            ->assertSee('Daftar dan tunggu verifikasi')
            ->assertSee('menunggu Warden');
    }

    public function test_email_registration_waits_for_warden_approval_before_email_login(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Penghuni Baru',
            'email' => 'new-resident@example.test',
            'password' => 'safe-password-123',
            'password_confirmation' => 'safe-password-123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Pendaftaran berhasil. Akun Anda menunggu verifikasi Warden. Silakan masuk setelah disetujui.');

        $resident = User::where('email', 'new-resident@example.test')->firstOrFail();

        $this->assertSame('tenant', $resident->role);
        $this->assertSame(User::REGISTRATION_PENDING, $resident->registration_status);
        $this->assertFalse($resident->is_active);
        $this->assertNull($resident->email_verified_at);
        $this->assertTrue(Hash::check('safe-password-123', $resident->password));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => 'new-resident@example.test',
            'password' => 'safe-password-123',
        ])->assertSessionHasErrors([
            'email' => 'Pendaftaran Anda sedang menunggu verifikasi Warden. Silakan masuk setelah disetujui.',
        ]);

        $this->assertGuest();

        $warden = User::factory()->create(['role' => 'warden']);
        $room = Room::create([
            'name' => 'Kamar 12',
            'type' => 'Standard',
            'size' => '3 x 3 m',
            'monthly_price' => 700000,
            'status' => 'vacant',
        ]);

        $this->actingAs($warden)->patch(route('warden.residents.approve', $resident), [
            'phone' => '081234567890',
            'room_id' => $room->id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->post(route('login.store'), [
            'email' => 'new-resident@example.test',
            'password' => 'safe-password-123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($resident->fresh());
        $this->assertSame(User::REGISTRATION_APPROVED, $resident->fresh()->registration_status);
    }

    public function test_email_registration_rejects_mismatched_password_confirmation(): void
    {
        $this->from(route('login'))->post(route('register.store'), [
            'name' => 'Pendaftar Baru',
            'email' => 'new-resident@example.test',
            'password' => 'safe-password-123',
            'password_confirmation' => 'different-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'new-resident@example.test']);
        $this->assertGuest();
    }

    public function test_email_registration_rejects_an_existing_email_address(): void
    {
        User::factory()->create(['email' => 'existing-resident@example.test']);

        $this->from(route('login'))->post(route('register.store'), [
            'name' => 'Pendaftar Baru',
            'email' => 'existing-resident@example.test',
            'password' => 'safe-password-123',
            'password_confirmation' => 'safe-password-123',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_inactive_approved_tenant_cannot_sign_in_with_email_and_password(): void
    {
        $tenant = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => User::REGISTRATION_APPROVED,
            'is_active' => false,
        ]);

        $this->post(route('login.store'), [
            'email' => $tenant->email,
            'password' => 'password',
        ])->assertSessionHasErrors([
            'email' => 'Akun penghuni belum disetujui atau sedang tidak aktif. Silakan hubungi Warden.',
        ]);

        $this->assertGuest();
    }

    public function test_owner_can_still_sign_in_with_email_and_password(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->post(route('login.store'), [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($owner);
    }

    public function test_google_registration_redirect_remembers_registration_intent(): void
    {
        Config::set('services.google.client_id', 'test-client-id');
        Config::set('services.google.client_secret', 'test-client-secret');
        Socialite::fake('google');

        $this->get(route('google.redirect', ['intent' => 'register']))
            ->assertRedirect()
            ->assertSessionHas('google_auth_intent', 'register');
    }

    public function test_google_registration_creates_a_pending_account_without_logging_in(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-new-resident',
            'name' => 'Pendaftar Baru',
            'email' => 'new-resident@example.test',
            'verified_email' => true,
        ]));

        $this->withSession(['google_auth_intent' => 'register'])
            ->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $resident = User::where('email', 'new-resident@example.test')->firstOrFail();
        $this->assertSame('tenant', $resident->role);
        $this->assertSame('pending', $resident->registration_status);
        $this->assertFalse($resident->is_active);
        $this->assertNull($resident->phone);
        $this->assertGuest();

        $this->get(route('resident.bills'))->assertRedirect(route('login'));
    }

    public function test_google_login_prompts_unregistered_visitors_to_register(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-unregistered',
            'name' => 'Belum Terdaftar',
            'email' => 'unregistered@example.test',
            'verified_email' => true,
        ]));

        $this->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'unregistered@example.test']);
        $this->assertGuest();
    }

    public function test_unverified_google_email_cannot_register(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-unverified',
            'name' => 'Email Belum Terverifikasi',
            'email' => 'unverified@example.test',
            'verified_email' => false,
        ]));

        $this->withSession(['google_auth_intent' => 'register'])
            ->get(route('google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.test']);
    }

    public function test_warden_approves_a_pending_google_registration_and_assigns_a_vacant_room(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => 'pending',
            'is_active' => false,
            'phone' => null,
            'google_id' => 'google-resident-pending',
        ]);
        $room = Room::create([
            'name' => 'Kamar 09',
            'type' => 'Standard',
            'size' => '3 x 3 m',
            'monthly_price' => 700000,
            'status' => 'vacant',
        ]);

        $this->actingAs($warden)->get(route('warden.residents'))
            ->assertOk()
            ->assertSee('menunggu persetujuan')
            ->assertSee($resident->email)
            ->assertSee('Setujui & aktifkan akun', false);

        $this->actingAs($warden)->patch(route('warden.residents.approve', $resident), [
            'phone' => '081234567890',
            'room_id' => $room->id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $resident->id,
            'phone' => '081234567890',
            'is_active' => true,
            'registration_status' => 'approved',
        ]);
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'tenant_id' => $resident->id,
            'status' => 'occupied',
        ]);

        Socialite::fake('google', SocialiteUser::fake([
            'id' => $resident->google_id,
            'name' => $resident->name,
            'email' => $resident->email,
            'verified_email' => true,
        ]));

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($resident->fresh());
        $this->get(route('resident.bills'))->assertOk();
    }

    public function test_warden_cannot_approve_a_registration_into_an_occupied_room(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => 'pending',
            'is_active' => false,
        ]);
        $room = Room::create([
            'name' => 'Kamar 11',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'occupied',
        ]);

        $this->actingAs($warden)->patch(route('warden.residents.approve', $resident), [
            'phone' => '081234567890',
            'room_id' => $room->id,
        ])->assertUnprocessable();

        $this->assertSame('pending', $resident->fresh()->registration_status);
        $this->assertFalse($resident->fresh()->is_active);
        $this->assertNull($room->fresh()->tenant_id);
    }

    public function test_only_warden_can_approve_google_registrations(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => 'pending',
            'is_active' => false,
        ]);
        $room = Room::create([
            'name' => 'Kamar 10',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'vacant',
        ]);

        $this->actingAs($owner)->patch(route('warden.residents.approve', $resident), [
            'phone' => '081234567890',
            'room_id' => $room->id,
        ])->assertForbidden();

        $this->assertSame('pending', $resident->fresh()->registration_status);
        $this->assertSame('vacant', $room->fresh()->status);
    }

    public function test_warden_can_change_an_approved_residents_active_status(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => User::REGISTRATION_APPROVED,
            'is_active' => true,
        ]);

        $this->actingAs($warden)->get(route('warden.residents'))
            ->assertOk()
            ->assertSee('Status akun '.$resident->name)
            ->assertSee('Hapus')
            ->assertSee('Nonaktif');

        $this->actingAs($warden)->patch(route('warden.residents.status', $resident), [
            'status' => 'inactive',
        ])->assertRedirect()->assertSessionHas('success', 'Status penghuni berhasil diperbarui.');

        $this->assertDatabaseHas('users', ['id' => $resident->id, 'is_active' => false]);

        $this->patch(route('warden.residents.status', $resident), [
            'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $resident->id, 'is_active' => true]);
    }

    public function test_warden_cannot_change_status_with_an_invalid_value(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => User::REGISTRATION_APPROVED,
            'is_active' => true,
        ]);

        $this->actingAs($warden)->patch(route('warden.residents.status', $resident), [
            'status' => 'pending',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseHas('users', ['id' => $resident->id, 'is_active' => true]);
    }

    public function test_only_warden_can_change_resident_status(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => User::REGISTRATION_APPROVED,
            'is_active' => true,
        ]);

        $this->actingAs($owner)->patch(route('warden.residents.status', $resident), [
            'status' => 'inactive',
        ])->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $resident->id, 'is_active' => true]);
    }

    public function test_only_warden_can_open_room_management(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get(route('warden.residents'))->assertForbidden();
    }

    public function test_warden_can_delete_a_vacant_room_and_its_photo(): void
    {
        Storage::fake('public');
        $warden = User::factory()->create(['role' => 'warden']);
        $photoPath = UploadedFile::fake()->image('room.jpg')->store('rooms', 'public');
        $room = Room::create([
            'name' => 'Kamar 20',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'vacant',
            'photo_path' => $photoPath,
        ]);

        $this->actingAs($warden)->delete(route('warden.rooms.destroy', $room))
            ->assertRedirect()
            ->assertSessionHas('success', 'Data kamar berhasil dihapus.');

        $this->assertModelMissing($room);
        Storage::disk('public')->assertMissing($photoPath);
    }

    public function test_warden_cannot_delete_an_occupied_room(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $room = Room::create([
            'name' => 'Kamar 21',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'occupied',
            'tenant_id' => $resident->id,
        ]);

        $this->actingAs($warden)->delete(route('warden.rooms.destroy', $room))
            ->assertRedirect()
            ->assertSessionHasErrors([
                'room' => 'Kamar yang masih terisi tidak dapat dihapus. Kosongkan kamar terlebih dahulu.',
            ]);

        $this->assertModelExists($room);
        $this->assertSame($resident->id, $room->fresh()->tenant_id);
    }

    public function test_warden_can_delete_a_resident_without_bills_and_release_their_room(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'registration_status' => User::REGISTRATION_APPROVED,
        ]);
        $room = Room::create([
            'name' => 'Kamar 22',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'occupied',
            'tenant_id' => $resident->id,
        ]);

        $this->actingAs($warden)->delete(route('warden.residents.destroy', $resident))
            ->assertRedirect()
            ->assertSessionHas('success', 'Data penghuni berhasil dihapus.');

        $this->assertModelMissing($resident);
        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'vacant',
            'tenant_id' => null,
        ]);
    }

    public function test_warden_cannot_delete_a_resident_with_bills_or_payment_proofs(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $room = Room::create([
            'name' => 'Kamar 23',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'occupied',
            'tenant_id' => $resident->id,
        ]);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);
        $proof = PaymentProof::create([
            'bill_id' => $bill->id,
            'file_path' => 'payment-proofs/proof.jpg',
        ]);

        $this->actingAs($warden)->delete(route('warden.residents.destroy', $resident))
            ->assertRedirect()
            ->assertSessionHasErrors([
                'resident' => 'Penghuni tidak dapat dihapus karena masih memiliki tagihan atau riwayat pembayaran.',
            ]);

        $this->assertModelExists($resident);
        $this->assertModelExists($bill);
        $this->assertModelExists($proof);
        $this->assertSame($resident->id, $room->fresh()->tenant_id);
    }

    public function test_only_warden_can_delete_rooms_or_residents(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $room = Room::create([
            'name' => 'Kamar 24',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'vacant',
        ]);

        $this->actingAs($owner)->delete(route('warden.rooms.destroy', $room))->assertForbidden();
        $this->delete(route('warden.residents.destroy', $resident))->assertForbidden();

        $this->assertModelExists($room);
        $this->assertModelExists($resident);
    }

    public function test_owner_can_view_complete_payment_archive(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);

        $this->actingAs($owner)->get(route('owner.payments'))->assertOk()->assertSee('Arsip masih kosong');
    }

    public function test_owner_can_require_manual_verification_before_approving_payment_proof(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'pending',
        ]);
        $proof = PaymentProof::create([
            'bill_id' => $bill->id,
            'file_path' => 'payment-proofs/transfer.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->patch(route('owner.payments.review', $proof), [
                'decision' => 'approved',
            ])
            ->assertSessionHasErrors('verified_manually');

        $this->actingAs($owner)
            ->patch(route('owner.payments.review', $proof), [
                'decision' => 'approved',
                'verified_manually' => '1',
                'review_note' => 'Nominal dan tujuan transfer sudah dicocokkan.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $proof->fresh()->status);
        $this->assertSame($owner->id, $proof->fresh()->verified_by);
        $this->assertSame('paid', $bill->fresh()->status);
    }

    public function test_warden_can_change_bill_status_and_open_the_payment_proof_archive(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);

        $this->actingAs($warden)->get(route('warden.bills'))
            ->assertOk()
            ->assertSee('Arsip semua bukti')
            ->assertSee('Status pembayaran '.$resident->name);

        $this->patch(route('warden.bills.status', $bill), [
            'status' => 'paid',
        ])->assertRedirect()->assertSessionHas('success', 'Status pembayaran berhasil diperbarui.');

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'status' => 'paid']);

        $proof = PaymentProof::create([
            'bill_id' => $bill->id,
            'file_path' => 'payment-proofs/transfer.jpg',
            'status' => 'approved',
            'verified_by' => $warden->id,
        ]);

        $this->get(route('warden.payment-archive'))
            ->assertOk()
            ->assertSee($resident->name)
            ->assertSee('Lihat bukti')
            ->assertSee(route('proof.show', $proof));

        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->get(route('warden.payment-archive'))->assertForbidden();
    }

    public function test_warden_cannot_manually_change_bill_status_while_a_proof_is_pending(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'pending',
        ]);
        PaymentProof::create([
            'bill_id' => $bill->id,
            'file_path' => 'payment-proofs/pending.jpg',
            'status' => 'pending',
        ]);

        $this->actingAs($warden)->patch(route('warden.bills.status', $bill), [
            'status' => 'paid',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'status' => 'pending']);
    }

    public function test_warden_cannot_set_pending_as_a_manual_bill_status(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);

        $this->actingAs($warden)->patch(route('warden.bills.status', $bill), [
            'status' => 'pending',
        ])->assertSessionHasErrors('status');

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'status' => 'unpaid']);
    }

    public function test_only_warden_can_update_a_bill_status(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $resident = User::factory()->create(['role' => 'tenant']);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);

        $this->actingAs($owner)->patch(route('warden.bills.status', $bill), [
            'status' => 'paid',
        ])->assertForbidden();

        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'status' => 'unpaid']);
    }

    public function test_resident_can_see_configured_payment_destination(): void
    {
        Config::set('kost.payment_bank', 'BCA');
        Config::set('kost.payment_account_number', '1234567890');
        Config::set('kost.payment_account_holder', 'Pemilik Kost');
        $resident = User::factory()->create(['role' => 'tenant', 'is_active' => true]);

        $this->actingAs($resident)->get(route('resident.bills'))
            ->assertOk()
            ->assertSee('REKENING TUJUAN')
            ->assertSee('BCA')
            ->assertSee('NO. REKENING')
            ->assertSee('1234567890')
            ->assertSee('ATAS NAMA')
            ->assertSee('Pemilik Kost')
            ->assertSee('unggah bukti pembayaran');
    }

    public function test_resident_without_bills_is_told_to_wait_for_warden_to_create_one_before_uploading_proof(): void
    {
        $resident = User::factory()->create(['role' => 'tenant', 'is_active' => true]);

        $this->actingAs($resident)->get(route('resident.bills'))
            ->assertOk()
            ->assertSee('Belum ada tagihan')
            ->assertSee('Pak Prayit perlu membuat tagihan bulanan terlebih dahulu')
            ->assertSee('mengunggah bukti transfer pada tagihan tersebut');
    }

    public function test_resident_can_upload_proof_for_a_manually_paid_bill_without_an_approved_proof(): void
    {
        Storage::fake('local');
        $resident = User::factory()->create(['role' => 'tenant']);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'paid',
        ]);

        $this->actingAs($resident)->get(route('resident.bills'))
            ->assertOk()
            ->assertSee('Pilih foto struk pembayaran')
            ->assertSee('Kirim bukti pembayaran');

        $this->post(route('resident.proofs.store', $bill), [
            'proof' => UploadedFile::fake()->image('transfer.jpg'),
        ])->assertRedirect();

        $proof = $bill->proofs()->firstOrFail();
        Storage::disk('local')->assertExists($proof->file_path);
        $this->assertDatabaseHas('bills', ['id' => $bill->id, 'status' => 'pending']);
    }

    public function test_resident_does_not_see_incomplete_payment_destination(): void
    {
        Config::set('kost.payment_bank', 'BCA');
        Config::set('kost.payment_account_number', '');
        Config::set('kost.payment_account_holder', 'Pemilik Kost');
        $resident = User::factory()->create(['role' => 'tenant', 'is_active' => true]);

        $this->actingAs($resident)->get(route('resident.bills'))
            ->assertOk()
            ->assertDontSee('REKENING TUJUAN');
    }

    public function test_owner_dashboard_displays_live_stats_room_gallery_and_rules_callout(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant', 'is_active' => true]);
        Room::create([
            'name' => 'Kamar 01',
            'type' => 'Standard',
            'size' => '3 x 3 m',
            'monthly_price' => 700000,
            'status' => 'occupied',
            'tenant_id' => $tenant->id,
        ]);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Penghuni aktif')
            ->assertSee('Kamar 01')
            ->assertSee('Jam malam')
            ->assertSee('Rp 700.000');
    }

    public function test_owner_revenue_chart_counts_only_verified_paid_bills_for_recent_months(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $tenant = User::factory()->create(['role' => 'tenant']);
        $currentMonth = now()->startOfMonth();

        Bill::create([
            'tenant_id' => $tenant->id,
            'billing_month' => $currentMonth->toDateString(),
            'amount' => 700000,
            'due_date' => $currentMonth->copy()->endOfMonth()->toDateString(),
            'status' => 'paid',
        ]);
        Bill::create([
            'tenant_id' => $tenant->id,
            'billing_month' => $currentMonth->copy()->subMonth()->toDateString(),
            'amount' => 575000,
            'due_date' => $currentMonth->copy()->subMonth()->endOfMonth()->toDateString(),
            'status' => 'unpaid',
        ]);
        Bill::create([
            'tenant_id' => $tenant->id,
            'billing_month' => $currentMonth->copy()->subMonths(7)->toDateString(),
            'amount' => 400000,
            'due_date' => $currentMonth->copy()->subMonths(7)->endOfMonth()->toDateString(),
            'status' => 'paid',
        ]);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Diagram pemasukan 6 bulan terakhir')
            ->assertSee('Tagihan berstatus lunas, dari verifikasi bukti atau pembaruan status oleh Pak Prayit.')
            ->assertSee('aria-label="'.$currentMonth->translatedFormat('M').': Rp 700.000"', false)
            ->assertSee('aria-label="'.$currentMonth->copy()->subMonth()->translatedFormat('M').': Rp 0"', false);
    }

    public function test_warden_can_upload_property_photos_for_the_front_page(): void
    {
        Storage::fake('public');
        $warden = User::factory()->create(['role' => 'warden']);

        $this->actingAs($warden)->post(route('warden.property-photos.store'), [
            'photos' => [
                UploadedFile::fake()->image('front.jpg'),
                UploadedFile::fake()->image('common-area.png'),
            ],
        ])->assertRedirect();

        $photos = PropertyPhoto::all();
        $this->assertCount(2, $photos);
        foreach ($photos as $photo) {
            Storage::disk('public')->assertExists($photo->path);
        }

        $this->actingAs($warden)->get(route('warden.residents'))
            ->assertOk()
            ->assertSee('Galeri halaman depan')
            ->assertSee('Ganti foto kamar')
            ->assertSee('storage/property-photos/', false);

        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Galeri halaman depan')
            ->assertDontSee('Tambah foto kost');

        $this->get('/')
            ->assertOk()
            ->assertSee('property-hero-photo')
            ->assertDontSee('property-gallery-title')
            ->assertDontSee('property-gallery-public');
    }

    public function test_only_warden_can_manage_property_photos_and_warden_can_delete_them(): void
    {
        Storage::fake('public');
        $warden = User::factory()->create(['role' => 'warden']);
        $owner = User::factory()->create(['role' => 'owner']);
        $path = UploadedFile::fake()->image('front.jpg')->store('property-photos', 'public');
        $photo = PropertyPhoto::create(['path' => $path]);

        $this->actingAs($owner)->post(route('warden.property-photos.store'), [
            'photos' => [UploadedFile::fake()->image('unauthorized.jpg')],
        ])->assertForbidden();
        $this->delete(route('warden.property-photos.destroy', $photo))->assertForbidden();
        $this->assertModelExists($photo);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($warden)->delete(route('warden.property-photos.destroy', $photo))->assertRedirect();
        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_property_gallery_rejects_more_photos_than_remaining_slots(): void
    {
        Storage::fake('public');
        $warden = User::factory()->create(['role' => 'warden']);
        foreach (range(1, 5) as $number) {
            PropertyPhoto::create(['path' => 'property-photos/existing-'.$number.'.jpg']);
        }

        $this->actingAs($warden)->post(route('warden.property-photos.store'), [
            'photos' => [
                UploadedFile::fake()->image('new-one.jpg'),
                UploadedFile::fake()->image('new-two.jpg'),
            ],
        ])->assertSessionHasErrors('photos');

        $this->assertDatabaseCount('property_photos', 5);
        Storage::disk('public')->assertDirectoryEmpty('property-photos');
    }

    public function test_warden_can_replace_a_room_photo_and_remove_the_previous_file(): void
    {
        Storage::fake('public');
        $warden = User::factory()->create(['role' => 'warden']);
        $previousPhotoPath = UploadedFile::fake()->image('previous.jpg')->store('rooms', 'public');
        $room = Room::create([
            'name' => 'Kamar 01',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'vacant',
            'photo_path' => $previousPhotoPath,
        ]);

        $this->actingAs($warden)->patch(route('warden.rooms.photo.update', $room), [
            'photo' => UploadedFile::fake()->image('replacement.jpg'),
        ])->assertRedirect();

        $room->refresh();
        $this->assertNotSame($previousPhotoPath, $room->photo_path);
        Storage::disk('public')->assertMissing($previousPhotoPath);
        Storage::disk('public')->assertExists($room->photo_path);

        $this->get('/')->assertSee('storage/'.$room->photo_path, false);
    }

    public function test_owner_cannot_replace_a_room_photo(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'owner']);
        $room = Room::create([
            'name' => 'Kamar 01',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'vacant',
        ]);

        $this->actingAs($owner)->patch(route('warden.rooms.photo.update', $room), [
            'photo' => UploadedFile::fake()->image('unauthorized.jpg'),
        ])->assertForbidden();

        $this->assertModelExists($room);
        $this->assertNull($room->fresh()->photo_path);
        Storage::disk('public')->assertDirectoryEmpty('rooms');
    }

    public function test_login_submit_button_is_labeled_simply_as_masuk(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('>Masuk <span', false)
            ->assertDontSee('Masuk sebagai pengelola');
    }

    public function test_warden_can_add_a_room_and_public_inventory_reflects_it(): void
    {
        Storage::fake('public');
        $warden = User::factory()->create(['role' => 'warden']);

        $this->actingAs($warden)->post(route('warden.rooms.store'), [
            'name' => 'Kamar 08',
            'type' => 'Standard',
            'size' => '3 x 3 m',
            'status' => 'vacant',
            'photo' => UploadedFile::fake()->image('room.jpg'),
        ])->assertRedirect();

        $room = Room::firstOrFail();
        $this->assertSame(700000, $room->monthly_price);
        Storage::disk('public')->assertExists($room->photo_path);
        $this->get('/')->assertSee('1 kamar tersedia')->assertSee('Foto kamar Tipe 1 — Standard');
    }

    public function test_warden_can_upload_a_photo_for_each_room_type_and_the_public_catalog_displays_it(): void
    {
        Storage::fake('public');
        $warden = User::factory()->create(['role' => 'warden']);
        $roomTypes = [
            ['name' => 'Kamar Standard', 'type' => 'Standard', 'status' => 'vacant', 'photo' => 'standard.jpg'],
            ['name' => 'Kamar Ekonomis', 'type' => 'Ekonomis', 'status' => 'vacant', 'photo' => 'ekonomis.jpg'],
            ['name' => 'Kamar Dalam', 'type' => 'Kamar mandi dalam', 'status' => 'vacant', 'photo' => 'dalam.jpg'],
        ];

        foreach ($roomTypes as $roomType) {
            $this->actingAs($warden)->post(route('warden.rooms.store'), [
                'name' => $roomType['name'],
                'type' => $roomType['type'],
                'status' => $roomType['status'],
                'photo' => UploadedFile::fake()->image($roomType['photo']),
            ])->assertRedirect();
        }

        $this->assertDatabaseCount('rooms', 3);
        foreach (Room::all() as $room) {
            Storage::disk('public')->assertExists($room->photo_path);
        }

        $response = $this->get('/');
        $response->assertOk();
        foreach (['Tipe 1 — Standard', 'Tipe 2 — Ekonomis', 'Kamar mandi dalam'] as $roomType) {
            $response->assertSee('Foto kamar '.$roomType);
        }
        foreach (Room::all() as $room) {
            $response->assertSee('storage/'.$room->photo_path, false);
        }
    }

    public function test_public_room_photo_url_serves_files_from_the_public_disk(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('rooms/public-room-photo.txt', 'room-photo-content');

        $this->get('/storage/rooms/public-room-photo.txt')->assertOk();
    }

    public function test_warden_can_create_tenant_and_monthly_bill_once(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $room = Room::create([
            'name' => 'Kamar 01',
            'type' => 'Ekonomis',
            'size' => '2 x 2 m',
            'monthly_price' => 575000,
            'status' => 'vacant',
        ]);

        $this->actingAs($warden)->post(route('warden.residents.store'), [
            'name' => 'Penghuni Uji',
            'email' => 'resident@example.test',
            'phone' => '081234567890',
            'room_id' => $room->id,
        ])->assertRedirect();

        $tenant = User::where('email', 'resident@example.test')->firstOrFail();
        $this->assertSame('tenant', $tenant->role);
        $this->assertSame($tenant->id, $room->fresh()->tenant_id);
        $this->assertSame('occupied', $room->fresh()->status);

        $payload = ['billing_month' => '2026-11', 'due_date' => '2026-11-10'];
        $this->post(route('warden.bills.generate'), $payload)->assertSessionHas('success', '1 tagihan baru berhasil dibuat. Tagihan yang sudah ada tidak digandakan.');
        $this->post(route('warden.bills.generate'), $payload)->assertSessionHas('success', '0 tagihan baru berhasil dibuat. Tagihan yang sudah ada tidak digandakan.');

        $this->assertDatabaseCount('bills', 1);
        $this->assertSame(575000, Bill::firstOrFail()->amount);
    }

    public function test_resident_proof_is_private_and_warden_review_notifies_resident(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $resident = User::factory()->create(['role' => 'tenant']);
        $otherResident = User::factory()->create(['role' => 'tenant']);
        $warden = User::factory()->create(['role' => 'warden']);
        $bill = Bill::create([
            'tenant_id' => $resident->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);

        $this->actingAs($resident)->get(route('resident.bills'))
            ->assertOk()
            ->assertSee('Pilih foto struk pembayaran')
            ->assertSee('accept="image/jpeg,image/png,image/webp"', false);

        $this->actingAs($resident)->post(route('resident.proofs.store', $bill), [
            'proof' => UploadedFile::fake()->image('transfer.png'),
        ])->assertRedirect();

        $proof = $bill->proofs()->firstOrFail();
        Storage::disk('local')->assertExists($proof->file_path);
        Storage::disk('public')->assertDirectoryEmpty('payment-proofs');

        $owner = User::factory()->create(['role' => 'owner']);
        $this->actingAs($owner)->get(route('owner.payments'))
            ->assertOk()
            ->assertSee($resident->email)
            ->assertSee(route('proof.show', $proof));

        $this->actingAs($warden)->get(route('warden.payment-archive'))
            ->assertOk()
            ->assertSee($resident->email)
            ->assertSee(route('proof.show', $proof));
        $this->get(route('proof.show', $proof))->assertOk();

        $this->actingAs($otherResident)->get(route('proof.show', $proof))->assertForbidden();

        $this->actingAs($warden)->patch(route('warden.payments.review', $proof), [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertDatabaseHas('resident_messages', [
            'user_id' => $resident->id,
            'title' => 'Pembayaran dikonfirmasi',
        ]);
        $this->assertInstanceOf(ResidentMessage::class, $resident->messages()->first());
        $this->actingAs($resident)->get(route('resident.bills'))
            ->assertOk()
            ->assertDontSee('Pilih foto struk pembayaran');
        $this->post(route('resident.proofs.store', $bill), [
            'proof' => UploadedFile::fake()->image('duplicate.png'),
        ])->assertUnprocessable();
        $this->assertDatabaseCount('payment_proofs', 1);

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Diagram pemasukan 6 bulan terakhir')
            ->assertSee('Rp 700.000')
            ->assertSee('Bukti transfer terbaru')
            ->assertSee('Lihat foto bukti');
    }

    public function test_public_homepage_shows_configured_address(): void
    {
        Config::set('kost.address', 'Kos griya Widya 2, Tinjomoyo');

        $this->get('/')
            ->assertOk()
            ->assertSee('Kos griya Widya 2, Tinjomoyo');
    }

    public function test_warden_can_update_resident_phone_and_move_room(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $resident = User::factory()->create([
            'role' => 'tenant',
            'phone' => '081234567890',
            'registration_status' => User::REGISTRATION_APPROVED,
            'is_active' => true,
        ]);
        $oldRoom = Room::create([
            'name' => 'Kamar Lama',
            'type' => 'Standard',
            'monthly_price' => 700000,
            'status' => 'occupied',
            'tenant_id' => $resident->id,
        ]);
        $newRoom = Room::create([
            'name' => 'Kamar Baru',
            'type' => 'Ekonomis',
            'monthly_price' => 575000,
            'status' => 'vacant',
        ]);

        $this->actingAs($warden)->patch(route('warden.residents.update', $resident), [
            'phone' => '089876543210',
            'room_id' => $newRoom->id,
        ])->assertRedirect()->assertSessionHas('success', 'Data penghuni berhasil diperbarui.');

        $this->assertSame('089876543210', $resident->fresh()->phone);
        $this->assertSame('vacant', $oldRoom->fresh()->status);
        $this->assertNull($oldRoom->fresh()->tenant_id);
        $this->assertSame('occupied', $newRoom->fresh()->status);
        $this->assertSame($resident->id, $newRoom->fresh()->tenant_id);
    }

    public function test_warden_can_update_room_details(): void
    {
        $warden = User::factory()->create(['role' => 'warden']);
        $room = Room::create([
            'name' => 'Kamar 01',
            'type' => 'Standard',
            'size' => '3 x 3 m',
            'monthly_price' => 700000,
            'status' => 'vacant',
        ]);

        $this->actingAs($warden)->patch(route('warden.rooms.update', $room), [
            'name' => 'Kamar 01 VIP',
            'type' => 'Kamar mandi dalam',
            'size' => '4 x 4 m',
            'status' => 'vacant',
        ])->assertRedirect()->assertSessionHas('success', 'Status kamar berhasil diperbarui.');

        $fresh = $room->fresh();
        $this->assertSame('Kamar 01 VIP', $fresh->name);
        $this->assertSame('Kamar mandi dalam', $fresh->type);
        $this->assertSame('4 x 4 m', $fresh->size);
        $this->assertSame(700000, $fresh->monthly_price);
    }
}
