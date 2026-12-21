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
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('room_number');
            $table->unsignedTinyInteger('floor')->default(1);
            $table->string('size')->nullable(); // contoh: 3x4 m
            $table->unsignedBigInteger('monthly_price'); // Rupiah tanpa desimal
            $table->unsignedBigInteger('deposit_amount')->default(0);
            $table->string('status')->default('available')->index(); // available, booked, occupied, maintenance
            $table->json('facilities')->nullable();
            $table->json('images')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['property_id', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};