<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unidad_serializada', function (Blueprint $table) {
            $table->dropForeign(['codigo_ing']);
            $table->string('codigo_ing', 20)->nullable()->change();
            $table->foreign('codigo_ing')
                ->references('codigo_ing')
                ->on('ingreso_almacen')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('unidad_serializada', function (Blueprint $table) {
            $table->dropForeign(['codigo_ing']);
            $table->string('codigo_ing', 20)->nullable(false)->change();
            $table->foreign('codigo_ing')
                ->references('codigo_ing')
                ->on('ingreso_almacen')
                ->restrictOnDelete();
        });
    }
};
