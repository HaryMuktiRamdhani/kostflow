<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('method'); // qris, va, transfer, cash
            $table->unsignedBigInteger('amount');
            $table->string('external_ref')->nullable()->unique(); // kunci webhook idempotency
            $table->string('status')->default('pending')->index(); // pending, settled, failed, expired, refunded
            $table->string('proof_path')->nullable(); // path private storage bukti transfer
            $table->json('gateway_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};