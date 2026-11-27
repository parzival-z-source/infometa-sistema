<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rol', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_rol');
            $table->enum('nombre', [
                'Administrador',
                'Asesor de Ventas',
                'Cajero',
                'Técnico de Ensamblaje',
            ])->unique();
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });

        Schema::create('usuario', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_usuario');
            $table->foreignId('id_rol')
                ->constrained('rol', 'id_rol')
                ->restrictOnDelete();
            $table->string('nombre_completo');
            $table->string('ci', 30)->unique();
            $table->string('correo')->unique();
            $table->string('password_hash');
            $table->enum('estado', ['Activo', 'Inactivo'])->default('Activo');
            $table->timestamp('ultimo_acceso')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sesion_activa', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_sesion');
            $table->foreignId('id_usuario')
                ->constrained('usuario', 'id_usuario')
                ->cascadeOnDelete();
            $table->string('token_jwt', 500);
            $table->dateTime('fecha_expiracion');
            $table->timestamps();
        });

        Schema::create('tasa_cambio', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id('id_tasa');
            $table->foreignId('id_usuario_admin')
                ->constrained('usuario', 'id_usuario')
                ->restrictOnDelete();
            $table->date('fecha')->unique();
            $table->time('hora_registro');
            $table->decimal('tasa_usd', 10, 2);
            $table->decimal('tasa_usdt', 10, 2);
            $table->integer('plazo_reserva_minutos')->default(120);
            $table->enum('estado', ['Vigente · Bloqueada', 'Histórico'])->default('Vigente · Bloqueada');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasa_cambio');
        Schema::dropIfExists('sesion_activa');
        Schema::dropIfExists('usuario');
        Schema::dropIfExists('rol');
    }
};
