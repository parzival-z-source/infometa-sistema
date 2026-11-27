<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cliente', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_cliente');
            $table->string('nombre_razon_social');
            $table->string('ci_nit', 30)->unique();
            $table->string('telefono', 30)->nullable();
            $table->string('correo')->nullable();
            $table->timestamps();
        });

        Schema::create('cotizacion', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_cot', 20)->primary();
            $table->foreignId('id_cliente')
                ->constrained('cliente', 'id_cliente')
                ->restrictOnDelete();
            $table->foreignId('id_asesor')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_hora')->useCurrent();
            $table->decimal('subtotal_usd', 10, 2);
            $table->decimal('descuento_usd', 10, 2)->default(0.00);
            $table->decimal('total_usd', 10, 2);
            $table->decimal('tasa_usd_ref', 10, 2);
            $table->decimal('total_bs_ref', 10, 2);
            $table->enum('estado', ['Borrador', 'Confirmada', 'Anulada'])->default('Borrador');
            $table->timestamps();
        });

        Schema::create('detalle_cotizacion', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_detalle');
            $table->string('codigo_cot', 20);
            $table->string('sku', 50);
            $table->integer('cantidad');
            $table->decimal('precio_unitario_usd', 10, 2);
            $table->decimal('subtotal_usd', 10, 2);
            $table->timestamps();

            $table->foreign('codigo_cot')
                ->references('codigo_cot')
                ->on('cotizacion')
                ->restrictOnDelete();
            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
        });

        Schema::create('orden_maestra', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_ord', 20)->primary();
            $table->string('codigo_cot', 20)->nullable();
            $table->foreignId('id_cliente')
                ->constrained('cliente', 'id_cliente')
                ->restrictOnDelete();
            $table->foreignId('id_asesor')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_hora')->useCurrent();
            $table->timestamp('fecha_vencimiento_reserva')->nullable();
            $table->enum('tipo_orden', ['Venta Directa', 'Ensamblaje']);
            $table->decimal('total_usd', 10, 2);
            $table->decimal('saldo_pendiente_usd', 10, 2);
            $table->enum('estado_tecnico', [
                'No Aplica',
                'Pendiente',
                'En Ensamblaje',
                'Instalación de Programas',
                'Control de Calidad',
                'Lista para Entrega',
            ])->default('No Aplica');
            $table->enum('estado_financiero', [
                'Pendiente de Cobro',
                'Anticipo Recibido',
                'Pagada',
                'Anulada',
            ])->default('Pendiente de Cobro');
            $table->enum('estado_entrega', ['Pendiente', 'Entregada'])->default('Pendiente');
            $table->timestamps();

            $table->foreign('codigo_cot')
                ->references('codigo_cot')
                ->on('cotizacion')
                ->restrictOnDelete();

            $table->index(['estado_financiero', 'estado_tecnico', 'estado_entrega'], 'idx_ord_estados');
        });

        Schema::create('detalle_orden', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_detalle');
            $table->string('codigo_ord', 20);
            $table->string('sku', 50);
            $table->integer('cantidad');
            $table->decimal('precio_unitario_usd', 10, 2);
            $table->decimal('subtotal_usd', 10, 2);
            $table->timestamps();

            $table->foreign('codigo_ord')
                ->references('codigo_ord')
                ->on('orden_maestra')
                ->restrictOnDelete();
            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_orden');
        Schema::dropIfExists('orden_maestra');
        Schema::dropIfExists('detalle_cotizacion');
        Schema::dropIfExists('cotizacion');
        Schema::dropIfExists('cliente');
    }
};
