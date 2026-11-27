<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('garantia_rma', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_rma', 20)->primary();
            $table->enum('origen', ['Devolución de Cliente', 'Stock Propio']);
            $table->string('codigo_ord_origen', 20)->nullable();
            $table->string('codigo_rep_origen', 20)->nullable();
            $table->foreignId('id_cliente')
                ->nullable()
                ->constrained('cliente', 'id_cliente')
                ->restrictOnDelete();
            $table->string('sku', 50);
            $table->string('numero_serie_defectuoso', 100);
            $table->text('descripcion_falla');
            $table->text('evaluacion_tecnica')->nullable();
            $table->foreignId('id_proveedor')
                ->constrained('proveedor', 'id_proveedor')
                ->restrictOnDelete();
            $table->string('referencia_reclamo', 100)->nullable();
            $table->enum('estado', [
                'En Cuarentena',
                'En Gestión con Proveedor',
                'Resuelto',
                'Cerrado',
            ])->default('En Cuarentena');
            $table->enum('dictamen_proveedor', ['Pendiente', 'Aceptado', 'Rechazado'])->default('Pendiente');
            $table->enum('tipo_resolucion', [
                'Reemplazo',
                'Reparación',
                'Nota de Crédito',
                'Devolución sin solución favorable',
            ])->nullable();
            $table->string('numero_serie_reemplazo', 100)->nullable();
            $table->foreignId('id_admin')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamps();

            $table->foreign('codigo_ord_origen')
                ->references('codigo_ord')
                ->on('orden_maestra')
                ->restrictOnDelete();
            $table->foreign('codigo_rep_origen')
                ->references('codigo_rep')
                ->on('reparacion')
                ->restrictOnDelete();
            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
        });

        Schema::create('autorizacion_excepcional', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_aut', 20)->primary();
            $table->enum('tipo_operacion', [
                'Consumo interno',
                'Ajuste de inventario',
                'Reembolso',
                'Reemplazo RMA',
            ]);
            $table->string('documento_origen', 20);
            $table->string('sku', 50)->nullable();
            $table->integer('cantidad')->default(0);
            $table->foreignId('id_solicitante')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->text('justificacion_solicitud');
            $table->timestamp('fecha_solicitud')->useCurrent();
            $table->enum('estado', [
                'Pendiente',
                'Aprobada Pendiente',
                'Ejecutada',
                'Rechazada',
            ])->default('Pendiente');
            $table->foreignId('id_admin_resolutor')
                ->nullable()
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->text('justificacion_decision')->nullable();
            $table->timestamp('fecha_resolucion')->nullable();
            $table->timestamps();

            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
        });

        Schema::create('unidad_serializada', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_unidad');
            $table->string('numero_serie', 100)->unique();
            $table->string('sku', 50);
            $table->enum('estado', [
                'Disponible',
                'Reservada',
                'Vendida/Instalada',
                'En Cuarentena',
                'En Gestión con Proveedor',
                'Reemplazada',
            ])->default('Disponible');
            $table->string('codigo_ing', 20);
            $table->string('codigo_ord', 20)->nullable();
            $table->string('codigo_rep', 20)->nullable();
            $table->string('codigo_rma', 20)->nullable();
            $table->string('url_foto_etiqueta')->nullable();
            $table->timestamps();

            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
            $table->foreign('codigo_ing')
                ->references('codigo_ing')
                ->on('ingreso_almacen')
                ->restrictOnDelete();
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
    }

    public function down(): void
    {
        Schema::dropIfExists('unidad_serializada');
        Schema::dropIfExists('autorizacion_excepcional');
        Schema::dropIfExists('garantia_rma');
    }
};
