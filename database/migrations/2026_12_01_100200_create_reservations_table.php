<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('phone', 20);
            $table->date('reserved_for')->index();
            $table->string('reserved_time', 5);               // "19:30"
            $table->unsignedTinyInteger('party_size');
            $table->string('notes', 200)->nullable();
            // pendiente | confirmada | cancelada
            $table->string('status', 12)->default('pendiente')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
