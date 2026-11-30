<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('database_trigger_logs', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 50);
            $table->string('action', 10); // INSERT, UPDATE, DELETE
            $table->string('record_id', 50);
            $table->text('old_values')->nullable();
            $table->text('new_values')->nullable();
            $table->timestamp('performed_at')->useCurrent();

            $table->index(['table_name', 'action']);
            $table->index('performed_at');
        });

        $isSqlite = DB::getDriverName() === 'sqlite';

        if ($isSqlite) {
            $this->createSqliteTriggers();
        } else {
            $this->createMysqlTriggers();
        }
    }

    public function down(): void
    {
        $triggers = [
            'trg_bills_after_insert',
            'trg_bills_after_update',
            'trg_bills_after_delete',
            'trg_proofs_after_insert',
            'trg_proofs_after_update',
            'trg_proofs_after_delete',
            'trg_rooms_after_insert',
            'trg_rooms_after_update',
            'trg_users_after_update',
        ];

        foreach ($triggers as $trigger) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
        }

        Schema::dropIfExists('database_trigger_logs');
    }

    private function createSqliteTriggers(): void
    {
        // 1. Bills triggers
        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_bills_after_insert AFTER INSERT ON bills
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'bills',
                    'INSERT',
                    NEW.id,
                    NULL,
                    json_object('tenant_id', NEW.tenant_id, 'amount', NEW.amount, 'status', NEW.status, 'due_date', NEW.due_date),
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_bills_after_update AFTER UPDATE ON bills
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'bills',
                    'UPDATE',
                    NEW.id,
                    json_object('amount', OLD.amount, 'status', OLD.status),
                    json_object('amount', NEW.amount, 'status', NEW.status),
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_bills_after_delete AFTER DELETE ON bills
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'bills',
                    'DELETE',
                    OLD.id,
                    json_object('tenant_id', OLD.tenant_id, 'amount', OLD.amount, 'status', OLD.status),
                    NULL,
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        // 2. Payment Proofs triggers
        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_proofs_after_insert AFTER INSERT ON payment_proofs
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'payment_proofs',
                    'INSERT',
                    NEW.id,
                    NULL,
                    json_object('bill_id', NEW.bill_id, 'status', NEW.status, 'file_path', NEW.file_path),
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_proofs_after_update AFTER UPDATE ON payment_proofs
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'payment_proofs',
                    'UPDATE',
                    NEW.id,
                    json_object('status', OLD.status, 'review_note', OLD.review_note),
                    json_object('status', NEW.status, 'review_note', NEW.review_note, 'verified_by', NEW.verified_by),
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_proofs_after_delete AFTER DELETE ON payment_proofs
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'payment_proofs',
                    'DELETE',
                    OLD.id,
                    json_object('bill_id', OLD.bill_id, 'status', OLD.status),
                    NULL,
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        // 3. Rooms triggers
        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_rooms_after_insert AFTER INSERT ON rooms
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'rooms',
                    'INSERT',
                    NEW.id,
                    NULL,
                    json_object('name', NEW.name, 'type', NEW.type, 'status', NEW.status, 'monthly_price', NEW.monthly_price),
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_rooms_after_update AFTER UPDATE ON rooms
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'rooms',
                    'UPDATE',
                    NEW.id,
                    json_object('name', OLD.name, 'status', OLD.status, 'tenant_id', OLD.tenant_id),
                    json_object('name', NEW.name, 'status', NEW.status, 'tenant_id', NEW.tenant_id),
                    CURRENT_TIMESTAMP
                );
            END;
        ");

        // 4. Users triggers (status/role audit)
        DB::unprepared("
            CREATE TRIGGER IF NOT EXISTS trg_users_after_update AFTER UPDATE ON users
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'users',
                    'UPDATE',
                    NEW.id,
                    json_object('is_active', OLD.is_active, 'registration_status', OLD.registration_status, 'role', OLD.role),
                    json_object('is_active', NEW.is_active, 'registration_status', NEW.registration_status, 'role', NEW.role),
                    CURRENT_TIMESTAMP
                );
            END;
        ");
    }

    private function createMysqlTriggers(): void
    {
        // 1. Bills triggers
        DB::unprepared("
            CREATE TRIGGER trg_bills_after_insert AFTER INSERT ON bills
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'bills',
                    'INSERT',
                    NEW.id,
                    NULL,
                    JSON_OBJECT('tenant_id', NEW.tenant_id, 'amount', NEW.amount, 'status', NEW.status, 'due_date', NEW.due_date),
                    NOW()
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER trg_bills_after_update AFTER UPDATE ON bills
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'bills',
                    'UPDATE',
                    NEW.id,
                    JSON_OBJECT('amount', OLD.amount, 'status', OLD.status),
                    JSON_OBJECT('amount', NEW.amount, 'status', NEW.status),
                    NOW()
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER trg_bills_after_delete AFTER DELETE ON bills
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'bills',
                    'DELETE',
                    OLD.id,
                    JSON_OBJECT('tenant_id', OLD.tenant_id, 'amount', OLD.amount, 'status', OLD.status),
                    NULL,
                    NOW()
                );
            END;
        ");

        // 2. Payment Proofs triggers
        DB::unprepared("
            CREATE TRIGGER trg_proofs_after_insert AFTER INSERT ON payment_proofs
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'payment_proofs',
                    'INSERT',
                    NEW.id,
                    NULL,
                    JSON_OBJECT('bill_id', NEW.bill_id, 'status', NEW.status, 'file_path', NEW.file_path),
                    NOW()
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER trg_proofs_after_update AFTER UPDATE ON payment_proofs
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'payment_proofs',
                    'UPDATE',
                    NEW.id,
                    JSON_OBJECT('status', OLD.status, 'review_note', OLD.review_note),
                    JSON_OBJECT('status', NEW.status, 'review_note', NEW.review_note, 'verified_by', NEW.verified_by),
                    NOW()
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER trg_proofs_after_delete AFTER DELETE ON payment_proofs
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'payment_proofs',
                    'DELETE',
                    OLD.id,
                    JSON_OBJECT('bill_id', OLD.bill_id, 'status', OLD.status),
                    NULL,
                    NOW()
                );
            END;
        ");

        // 3. Rooms triggers
        DB::unprepared("
            CREATE TRIGGER trg_rooms_after_insert AFTER INSERT ON rooms
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'rooms',
                    'INSERT',
                    NEW.id,
                    NULL,
                    JSON_OBJECT('name', NEW.name, 'type', NEW.type, 'status', NEW.status, 'monthly_price', NEW.monthly_price),
                    NOW()
                );
            END;
        ");

        DB::unprepared("
            CREATE TRIGGER trg_rooms_after_update AFTER UPDATE ON rooms
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'rooms',
                    'UPDATE',
                    NEW.id,
                    JSON_OBJECT('name', OLD.name, 'status', OLD.status, 'tenant_id', OLD.tenant_id),
                    JSON_OBJECT('name', NEW.name, 'status', NEW.status, 'tenant_id', NEW.tenant_id),
                    NOW()
                );
            END;
        ");

        // 4. Users triggers
        DB::unprepared("
            CREATE TRIGGER trg_users_after_update AFTER UPDATE ON users
            FOR EACH ROW
            BEGIN
                INSERT INTO database_trigger_logs (table_name, action, record_id, old_values, new_values, performed_at)
                VALUES (
                    'users',
                    'UPDATE',
                    NEW.id,
                    JSON_OBJECT('is_active', OLD.is_active, 'registration_status', OLD.registration_status, 'role', OLD.role),
                    JSON_OBJECT('is_active', NEW.is_active, 'registration_status', NEW.registration_status, 'role', NEW.role),
                    NOW()
                );
            END;
        ");
    }
};
