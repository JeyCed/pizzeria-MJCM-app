<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 60)->nullable(); // opcional (RP-03)
            // efectivo | tarjeta | transferencia (solo se registra, no se cobra desde el sistema)
            $table->string('payment_method', 20)->default('efectivo');
            // pendiente | en_preparacion | terminada | entregada
            $table->string('status', 20)->default('pendiente')->index();
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
