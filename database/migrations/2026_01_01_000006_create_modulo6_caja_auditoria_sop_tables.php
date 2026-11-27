<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caja_sesion', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_sesion');
            $table->foreignId('id_cajero')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->date('fecha');
            $table->time('hora_apertura');
            $table->time('hora_cierre')->nullable();
            $table->decimal('monto_inicial_bob', 10, 2)->default(0.00);
            $table->decimal('monto_inicial_usd', 10, 2)->default(0.00);
            $table->decimal('total_ingresos_bs', 10, 2)->default(0.00);
            $table->decimal('total_egresos_reembolsos_bs', 10, 2)->default(0.00);
            $table->decimal('efectivo_declarado_bob', 10, 2)->nullable();
            $table->decimal('efectivo_declarado_usd', 10, 2)->nullable();
            $table->decimal('diferencia_bob', 10, 2)->nullable();
            $table->decimal('diferencia_usd', 10, 2)->nullable();
            $table->text('justificacion_descuadre')->nullable();
            $table->enum('estado', ['Abierto', 'Cerrado'])->default('Abierto');
            $table->timestamps();
        });

        Schema::create('cobro_pago', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_cobro');
            $table->foreignId('id_sesion')
                ->constrained('caja_sesion', 'id_sesion')
                ->restrictOnDelete();
            $table->string('codigo_ord', 20)->nullable();
            $table->string('codigo_rep', 20)->nullable();
            $table->string('codigo_rma', 20)->nullable();
            $table->string('codigo_aut', 20)->nullable();
            $table->enum('tipo_operacion', ['Pago Total', 'Anticipo', 'Cobro de Saldo', 'Reembolso']);
            $table->timestamp('fecha_hora')->useCurrent();
            $table->decimal('monto_bs_efectivo', 10, 2)->default(0.00);
            $table->decimal('monto_usd_fisico', 10, 2)->default(0.00);
            $table->decimal('monto_qr_bs', 10, 2)->default(0.00);
            $table->decimal('monto_transferencia_bs', 10, 2)->default(0.00);
            $table->string('referencia_electronica', 100)->nullable();
            $table->decimal('tasa_usd_aplicada', 10, 2);
            $table->decimal('cambio_entregado_bs', 10, 2)->default(0.00);
            $table->decimal('total_consolidado_bs', 10, 2);
            $table->timestamps();

            $table->foreign('codigo_ord')
                ->references('codigo_ord')
                ->on('orden_maestra')
                ->restrictOnDelete();
            $table->foreign('codigo_rep')
                ->references('codigo_rep')
                ->on('reparacion')
                ->restrictOnDelete();
            $table->foreign('codigo_rma')
                ->references('codigo_rma')
                ->on('garantia_rma')
                ->restrictOnDelete();
            $table->foreign('codigo_aut')
                ->references('codigo_aut')
                ->on('autorizacion_excepcional')
                ->restrictOnDelete();
        });

        Schema::create('salida_comercial', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_sal', 20)->primary();
            $table->foreignId('id_cobro')
                ->constrained('cobro_pago', 'id_cobro')
                ->restrictOnDelete();
            $table->string('codigo_ord', 20)->nullable();
            $table->string('codigo_rep', 20)->nullable();
            $table->foreignId('id_cajero')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_hora')->useCurrent();
            $table->timestamps();

            $table->foreign('codigo_ord')
                ->references('codigo_ord')
                ->on('orden_maestra')
                ->restrictOnDelete();
            $table->foreign('codigo_rep')
                ->references('codigo_rep')
                ->on('reparacion')
                ->restrictOnDelete();
        });

        Schema::create('entrega_acta', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_entrega');
            $table->string('codigo_ord', 20)->nullable();
            $table->string('codigo_rep', 20)->nullable();
            $table->string('codigo_rma', 20)->nullable();
            $table->foreignId('id_asesor')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_hora')->useCurrent();
            $table->string('receptor_nombre');
            $table->string('receptor_ci', 30);
            $table->enum('tipo_acta', [
                'Entrega Comercial/Técnica',
                'Devolución sin Reparación',
                'Entrega Garantía RMA',
            ]);
            $table->timestamps();

            $table->foreign('codigo_ord')
                ->references('codigo_ord')
                ->on('orden_maestra')
                ->restrictOnDelete();
            $table->foreign('codigo_rep')
                ->references('codigo_rep')
                ->on('reparacion')
                ->restrictOnDelete();
            $table->foreign('codigo_rma')
                ->references('codigo_rma')
                ->on('garantia_rma')
                ->restrictOnDelete();
        });

        Schema::create('bitacora_auditoria', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_movimiento');
            $table->timestamp('fecha_hora')->useCurrent();
            $table->foreignId('id_usuario')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->string('rol_activo', 50);
            $table->enum('tipo_movimiento', [
                'Entrada de Stock',
                'Reserva de Stock',
                'Salida de Stock',
                'Cuarentena RMA',
                'Ajuste / Consumo Interno',
            ]);
            $table->string('sku', 50);
            $table->integer('cantidad_variacion');
            $table->integer('stock_fisico_anterior');
            $table->integer('stock_fisico_nuevo');
            $table->string('documento_origen', 20);
            $table->text('justificacion');
            $table->timestamps();

            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();

            $table->index('fecha_hora');
            $table->index('documento_origen');
        });

        Schema::create('documento_tecnico', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_doc');
            $table->string('titulo');
            $table->enum('categoria', ['SOP', 'Fabricantes', 'Garantías']);
            $table->string('ruta_pdf');
            $table->timestamp('fecha_actualizacion')->useCurrent();
            $table->foreignId('id_admin')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documento_tecnico');
        Schema::dropIfExists('bitacora_auditoria');
        Schema::dropIfExists('entrega_acta');
        Schema::dropIfExists('salida_comercial');
        Schema::dropIfExists('cobro_pago');
        Schema::dropIfExists('caja_sesion');
    }
};
