<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * mandatos_propiedad.split_canje_pct pasa a aceptar null: null significa "sin canje".
 * Antes la columna tenía 50 por defecto y un mandato sin canje quedaba con un reparto de 50 %
 * que no aplicaba. Los mandatos que ya existen sin canje (permite_canje = 0) quedan en null.
 *
 * Par: PropiedadService::guardarMandato (guarda null cuando no hay canje).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mandatos_propiedad', function (Blueprint $table) {
            $table->decimal('split_canje_pct', 5, 2)->nullable()->default(null)->change();
        });

        DB::table('mandatos_propiedad')->where('permite_canje', false)->update(['split_canje_pct' => null]);
    }

    public function down(): void
    {
        DB::table('mandatos_propiedad')->whereNull('split_canje_pct')->update(['split_canje_pct' => 50]);

        Schema::table('mandatos_propiedad', function (Blueprint $table) {
            $table->decimal('split_canje_pct', 5, 2)->default(50.00)->change();
        });
    }
};
