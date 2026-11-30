<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type');
            $table->string('size')->nullable();
            $table->unsignedInteger('monthly_price');
            $table->string('status')->default('vacant');
            $table->foreignId('tenant_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('photo_path')->nullable();
            $table->timestamps();

            $table->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
