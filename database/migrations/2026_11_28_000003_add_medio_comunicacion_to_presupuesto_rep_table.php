<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presupuesto_rep', function (Blueprint $table) {
            if (! Schema::hasColumn('presupuesto_rep', 'medio_comunicacion')) {
                $table->string('medio_comunicacion', 50)
                    ->nullable()
                    ->after('fecha_decision');
            }
        });
    }

    public function down(): void
    {
        Schema::table('presupuesto_rep', function (Blueprint $table) {
            if (Schema::hasColumn('presupuesto_rep', 'medio_comunicacion')) {
                $table->dropColumn('medio_comunicacion');
            }
        });
    }
};
