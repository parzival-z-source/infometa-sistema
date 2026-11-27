<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categoria', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_categoria');
            $table->string('nombre')->unique();
            $table->string('prefijo_sku', 10)->unique();
            $table->timestamps();
        });

        Schema::create('producto', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('sku', 50)->primary();
            $table->foreignId('id_categoria')
                ->constrained('categoria', 'id_categoria')
                ->restrictOnDelete();
            $table->string('nombre');
            $table->string('marca');
            $table->text('especificaciones')->nullable();
            $table->boolean('requiere_serie')->default(false);
            $table->enum('moneda_compra', ['BOB', 'USD', 'USDT'])->default('USD');
            $table->decimal('precio_compra', 10, 2)->default(0.00);
            $table->enum('moneda_venta', ['USD', 'BOB'])->default('USD');
            $table->decimal('precio_venta', 10, 2);
            $table->integer('stock_fisico')->default(0);
            $table->integer('stock_reservado')->default(0);
            $table->integer('stock_cuarentena')->default(0);
            $table->integer('stock_disponible')->storedAs('stock_fisico - stock_reservado');
            $table->integer('stock_minimo')->default(0);
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->timestamps();

            $table->index('nombre');
            $table->index('marca');
        });

        Schema::create('proveedor', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_proveedor');
            $table->string('razon_social');
            $table->string('nit', 30)->unique();
            $table->string('telefono', 30)->nullable();
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->timestamps();
        });

        Schema::create('compra', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_com', 20)->primary();
            $table->foreignId('id_proveedor')
                ->constrained('proveedor', 'id_proveedor')
                ->restrictOnDelete();
            $table->foreignId('id_admin')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->string('nro_factura_recibo', 100);
            $table->date('fecha');
            $table->enum('moneda_origen', ['BOB', 'USD', 'USDT']);
            $table->decimal('total_moneda_origen', 10, 2);
            $table->decimal('total_consolidado_bs', 10, 2);
            $table->decimal('tasa_usd_hist', 10, 2);
            $table->decimal('tasa_usdt_hist', 10, 2);
            $table->enum('estado', ['Pendiente', 'Recepción Parcial', 'Completada'])->default('Pendiente');
            $table->timestamps();
        });

        Schema::create('detalle_compra', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_detalle');
            $table->string('codigo_com', 20);
            $table->string('sku', 50);
            $table->integer('cantidad_adquirida');
            $table->integer('cantidad_recibida')->default(0);
            $table->enum('moneda', ['BOB', 'USD', 'USDT']);
            $table->decimal('costo_unitario', 10, 2);
            $table->timestamps();

            $table->foreign('codigo_com')
                ->references('codigo_com')
                ->on('compra')
                ->restrictOnDelete();
            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
        });

        Schema::create('ingreso_almacen', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->string('codigo_ing', 20)->primary();
            $table->string('codigo_com', 20);
            $table->foreignId('id_admin')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->timestamp('fecha_hora')->useCurrent();
            $table->integer('total_unidades');
            $table->timestamps();

            $table->foreign('codigo_com')
                ->references('codigo_com')
                ->on('compra')
                ->restrictOnDelete();
        });

        Schema::create('detalle_ingreso', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_detalle');
            $table->string('codigo_ing', 20);
            $table->string('sku', 50);
            $table->integer('cantidad_recibida');
            $table->timestamps();

            $table->foreign('codigo_ing')
                ->references('codigo_ing')
                ->on('ingreso_almacen')
                ->restrictOnDelete();
            $table->foreign('sku')
                ->references('sku')
                ->on('producto')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_ingreso');
        Schema::dropIfExists('ingreso_almacen');
        Schema::dropIfExists('detalle_compra');
        Schema::dropIfExists('compra');
        Schema::dropIfExists('proveedor');
        Schema::dropIfExists('producto');
        Schema::dropIfExists('categoria');
    }
};
