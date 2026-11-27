<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reparacion', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_rep', 20)->primary();
            $table->foreignId('id_cliente')
                ->constrained('cliente', 'id_cliente')
                ->restrictOnDelete();
            $table->foreignId('id_asesor')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->foreignId('id_tecnico')
                ->nullable()
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_ingreso')->useCurrent();
            $table->string('equipo_descripcion');
            $table->text('accesorios_recibidos')->nullable();
            $table->text('falla_reportada');
            $table->text('diagnostico')->nullable();
            $table->boolean('es_sin_cargo')->default(false);
            $table->enum('estado_tecnico', [
                'Pendiente de Diagnóstico',
                'En Diagnóstico',
                'Pendiente de Autorización',
                'En Reparación',
                'Control de Calidad',
                'Lista para Entrega',
                'Preparada para Devolución',
                'Derivada a RMA',
            ])->default('Pendiente de Diagnóstico');
            $table->enum('estado_financiero', [
                'Pendiente de Cobro',
                'Anticipo Recibido',
                'Pagada',
                'Sin Cargo',
                'Anulada',
            ])->default('Pendiente de Cobro');
            $table->enum('estado_entrega', [
                'Pendiente',
                'Entregada',
                'Devuelto sin Reparación',
            ])->default('Pendiente');
            $table->timestamps();

            $table->index(['estado_financiero', 'estado_tecnico', 'estado_entrega'], 'idx_rep_estados');
        });

        Schema::create('presupuesto_rep', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_presupuesto');
            $table->string('codigo_rep', 20);
            $table->string('version', 10);
            $table->timestamp('fecha_hora')->useCurrent();
            $table->decimal('costo_mano_obra_bs', 10, 2)->default(0.00);
            $table->decimal('costo_repuestos_bs', 10, 2)->default(0.00);
            $table->decimal('total_bs', 10, 2)->default(0.00);
            $table->enum('estado', [
                'Borrador',
                'Pendiente de Autorización',
                'Aprobado',
                'Rechazado',
            ])->default('Borrador');
            $table->foreignId('id_asesor_decision')
                ->nullable()
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_decision')->nullable();
            $table->text('observacion_cliente')->nullable();
            $table->timestamps();

            $table->foreign('codigo_rep')
                ->references('codigo_rep')
                ->on('reparacion')
                ->restrictOnDelete();
        });

        Schema::create('detalle_repuesto_rep', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_detalle');
            $table->foreignId('id_presupuesto')
                ->constrained('presupuesto_rep', 'id_presupuesto')
                ->restrictOnDelete();
            $table->string('sku', 50);
            $table->integer('cantidad');
            $table->decimal('precio_unitario_bs', 10, 2);
            $table->string('numero_serie_asignado', 100)->nullable();
            $table->timestamps();

            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
        });

        Schema::create('intervencion_tecnica', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_intervencion');
            $table->string('codigo_ord', 20)->nullable();
            $table->string('codigo_rep', 20)->nullable();
            $table->foreignId('id_tecnico')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_inicio')->useCurrent();
            $table->timestamp('fecha_fin')->nullable();
            $table->text('actividades_realizadas')->nullable();
            $table->text('programas_instalados')->nullable();
            $table->text('incidencias')->nullable();
            $table->text('observaciones_cierre')->nullable();
            $table->json('checklist_calidad_json')->nullable();
            $table->enum('resultado_calidad', ['Control Aprobado', 'Requiere Correcciones'])->nullable();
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

        Schema::create('evidencia_fotografica', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_evidencia');
            $table->enum('tipo_origen', ['ORD', 'REP', 'RMA']);
            $table->string('codigo_origen', 20);
            $table->enum('tipo_foto', ['Etiqueta S/N', 'Instalación/Trabajo', 'Recepción Falla']);
            $table->string('ruta_archivo_webp');
            $table->integer('peso_kb');
            $table->timestamp('fecha_hora')->useCurrent();
            $table->timestamps();

            $table->index(['tipo_origen', 'codigo_origen'], 'idx_evidencia_origen');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidencia_fotografica');
        Schema::dropIfExists('intervencion_tecnica');
        Schema::dropIfExists('detalle_repuesto_rep');
        Schema::dropIfExists('presupuesto_rep');
        Schema::dropIfExists('reparacion');
    }
};
