<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuario', function (Blueprint $table) {
            if (! Schema::hasColumn('usuario', 'ci')) {
                $table->string('ci', 30)->nullable()->unique()->after('nombre_completo');
            } else {
                $table->string('ci', 30)->nullable()->change();
            }

            if (! Schema::hasColumn('usuario', 'ubicacion')) {
                $table->string('ubicacion', 120)
                    ->nullable()
                    ->default('Alto San Pedro · Santa Cruz')
                    ->after('ci');
            }

            if (! Schema::hasColumn('usuario', 'ultimo_acceso')) {
                $table->timestamp('ultimo_acceso')->nullable()->after('estado');
            }
        });
    }

    public function down(): void
    {
        Schema::table('usuario', function (Blueprint $table) {
            if (Schema::hasColumn('usuario', 'ubicacion')) {
                $table->dropColumn('ubicacion');
            }
        });
    }
};
