<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cliente', function (Blueprint $table) {
            if (! Schema::hasColumn('cliente', 'tipo_documento')) {
                $table->enum('tipo_documento', ['CI', 'NIT'])
                    ->default('CI')
                    ->after('nombre_razon_social');
            }

            if (! Schema::hasColumn('cliente', 'direccion')) {
                $table->string('direccion', 255)
                    ->nullable()
                    ->after('correo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cliente', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('cliente', 'tipo_documento')) {
                $cols[] = 'tipo_documento';
            }
            if (Schema::hasColumn('cliente', 'direccion')) {
                $cols[] = 'direccion';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
