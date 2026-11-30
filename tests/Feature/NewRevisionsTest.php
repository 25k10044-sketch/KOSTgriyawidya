<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\DatabaseTriggerLog;
use App\Models\ErrorLog;
use App\Models\PaymentProof;
use App\Models\Room;
use App\Models\User;
use App\Services\ErrorReportService;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class NewRevisionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_displays_street_name_and_warden_contact(): void
    {
        Config::set('kost.address', 'Kos Griya Widya 2, Jl. Tinjomoyo No. 4, Semarang');
        Config::set('kost.whatsapp_number', '6281901240005');

        $this->get('/')
            ->assertOk()
            ->assertSee('📍 Kos Griya Widya 2, Jl. Tinjomoyo No. 4, Semarang')
            ->assertSee('Kontak Penjaga (Pak Prayit):')
            ->assertSee('https://wa.me/6281901240005', false)
            ->assertSee('WhatsApp: +6281901240005');
    }

    public function test_error_reporting_service_captures_exceptions_into_database_and_logs(): void
    {
        $service = app(ErrorReportService::class);
        $exception = new Exception('Testing custom exception report in Kos Griya Widya 2');

        $log = $service->report($exception, ['custom_key' => 'custom_val']);

        $this->assertNotNull($log);
        $this->assertInstanceOf(ErrorLog::class, $log);
        $this->assertSame('error', $log->severity);
        $this->assertSame('Testing custom exception report in Kos Griya Widya 2', $log->message);
        $this->assertSame(Exception::class, $log->exception_class);
        $this->assertDatabaseHas('error_logs', [
            'id' => $log->id,
            'severity' => 'error',
            'message' => 'Testing custom exception report in Kos Griya Widya 2',
        ]);
    }

    public function test_error_report_artisan_command_with_test_flag(): void
    {
        $this->artisan('error:report', ['--test' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('Berhasil dicatat ke error_logs');

        $this->assertDatabaseCount('error_logs', 1);

        $this->artisan('error:report', ['--limit' => 5])
            ->assertSuccessful()
            ->expectsOutputToContain('Total Error Tercatat');
    }

    public function test_database_triggers_log_bill_insert_update_and_delete(): void
    {
        $tenant = User::factory()->create(['role' => 'tenant']);

        // 1. Insert Trigger
        $bill = Bill::create([
            'tenant_id' => $tenant->id,
            'billing_month' => '2026-11-01',
            'amount' => 700000,
            'due_date' => '2026-11-10',
            'status' => 'unpaid',
        ]);

        $this->assertDatabaseHas('database_trigger_logs', [
            'table_name' => 'bills',
            'action' => 'INSERT',
            'record_id' => (string) $bill->id,
        ]);

        $insertLog = DatabaseTriggerLog::where('table_name', 'bills')->where('action', 'INSERT')->firstOrFail();
        $this->assertNull($insertLog->old_values);
        $this->assertSame('unpaid', $insertLog->new_values['status']);
        $this->assertEquals(700000, $insertLog->new_values['amount']);

        // 2. Update Trigger
        $bill->update(['status' => 'paid']);

        $this->assertDatabaseHas('database_trigger_logs', [
            'table_name' => 'bills',
            'action' => 'UPDATE',
            'record_id' => (string) $bill->id,
        ]);

        $updateLog = DatabaseTriggerLog::where('table_name', 'bills')->where('action', 'UPDATE')->firstOrFail();
        $this->assertSame('unpaid', $updateLog->old_values['status']);
        $this->assertSame('paid', $updateLog->new_values['status']);

        // 3. Delete Trigger
        $billId = $bill->id;
        $bill->delete();

        $this->assertDatabaseHas('database_trigger_logs', [
            'table_name' => 'bills',
            'action' => 'DELETE',
            'record_id' => (string) $billId,
        ]);

        $deleteLog = DatabaseTriggerLog::where('table_name', 'bills')->where('action', 'DELETE')->firstOrFail();
        $this->assertSame('paid', $deleteLog->old_values['status']);
        $this->assertNull($deleteLog->new_values);
    }

    public function test_database_triggers_log_room_insert_and_update(): void
    {
        // Insert Room
        $room = Room::create([
            'name' => 'Kamar 99',
            'type' => 'Standard',
            'status' => 'vacant',
            'monthly_price' => 700000,
        ]);

        $this->assertDatabaseHas('database_trigger_logs', [
            'table_name' => 'rooms',
            'action' => 'INSERT',
            'record_id' => (string) $room->id,
        ]);

        // Update Room
        $room->update(['status' => 'occupied']);

        $this->assertDatabaseHas('database_trigger_logs', [
            'table_name' => 'rooms',
            'action' => 'UPDATE',
            'record_id' => (string) $room->id,
        ]);
    }

    public function test_database_triggers_log_user_status_and_role_update(): void
    {
        $user = User::factory()->create([
            'role' => 'tenant',
            'is_active' => false,
            'registration_status' => User::REGISTRATION_PENDING,
        ]);

        $user->update([
            'is_active' => true,
            'registration_status' => User::REGISTRATION_APPROVED,
        ]);

        $this->assertDatabaseHas('database_trigger_logs', [
            'table_name' => 'users',
            'action' => 'UPDATE',
            'record_id' => (string) $user->id,
        ]);

        $userLog = DatabaseTriggerLog::where('table_name', 'users')->where('action', 'UPDATE')->firstOrFail();
        $this->assertSame(User::REGISTRATION_PENDING, $userLog->old_values['registration_status']);
        $this->assertSame(User::REGISTRATION_APPROVED, $userLog->new_values['registration_status']);
    }
}
