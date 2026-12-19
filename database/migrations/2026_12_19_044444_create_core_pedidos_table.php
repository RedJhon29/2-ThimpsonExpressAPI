<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders.pedidos', function (Blueprint $table) {
            $table->id();
            $table->uuid('usuario_id');
            $table->uuid('negocio_id');
            $table->uuid('servicio_id')->nullable();
            $table->string('idempotency_key')->unique();
            $table->string('estado')->default('pending');
            $table->integer('total_centavos');
            $table->text('direccion_entrega')->nullable();
            $table->string('telefono_contacto')->nullable();
            $table->timestamps();

            $table->foreign('usuario_id')->references('id')->on('core.usuarios');
            $table->foreign('negocio_id')->references('id')->on('core.negocios');
            $table->foreign('servicio_id')->references('id')->on('core.servicios');

            $table->index(['usuario_id', 'idempotency_key']);
            $table->index(['negocio_id', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders.pedidos');
    }
};
