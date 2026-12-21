<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedBigInteger('monthly_rent'); // snapshot harga saat kontrak dibuat
            $table->unsignedBigInteger('deposit_amount')->default(0); // snapshot deposit
            $table->unsignedTinyInteger('billing_day')->default(1); // tanggal jatuh tempo tiap bulan
            $table->string('status')->default('pending')->index(); // pending, active, ended, cancelled
            $table->timestamp('booking_expires_at')->nullable(); // batas auto-expire booking
            $table->timestamp('signed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leases');
    }
};