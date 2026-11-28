<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entrega_acta', function (Blueprint $table) {
            if (! Schema::hasColumn('entrega_acta', 'tipo_receptor')) {
                $table->enum('tipo_receptor', ['Titular', 'Tercero autorizado'])
                    ->default('Titular')
                    ->after('receptor_ci');
            }

            if (! Schema::hasColumn('entrega_acta', 'observaciones')) {
                $table->text('observaciones')
                    ->nullable()
                    ->after('tipo_acta');
            }
        });
    }

    public function down(): void
    {
        Schema::table('entrega_acta', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('entrega_acta', 'tipo_receptor')) {
                $cols[] = 'tipo_receptor';
            }
            if (Schema::hasColumn('entrega_acta', 'observaciones')) {
                $cols[] = 'observaciones';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
