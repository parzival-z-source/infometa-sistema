<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producto', function (Blueprint $table) {
            if (! Schema::hasColumn('producto', 'imagen_url')) {
                $table->string('imagen_url', 255)
                    ->nullable()
                    ->after('especificaciones');
            }
        });
    }

    public function down(): void
    {
        Schema::table('producto', function (Blueprint $table) {
            if (Schema::hasColumn('producto', 'imagen_url')) {
                $table->dropColumn('imagen_url');
            }
        });
    }
};
