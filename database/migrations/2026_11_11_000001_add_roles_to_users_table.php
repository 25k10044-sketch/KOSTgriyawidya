<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('tenant')->after('email');
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('google_id')->nullable()->unique()->after('phone');
            $table->boolean('is_active')->default(true)->after('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['role', 'phone', 'google_id', 'is_active']);
        });
    }
};
