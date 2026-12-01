<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enlaza el login de Laravel (users) con el dominio (personas).
 *
 * La tabla personas y su columna user_id vienen del esquema existente de
 * tucorredor_db (ver database/sql/2026_12_01_correcciones_esquema.sql).
 * Se omite si personas no existe (p. ej. tests con SQLite en memoria).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personas') || ! Schema::hasColumn('personas', 'user_id')) {
            return;
        }

        Schema::table('personas', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_personas_user')
                ->references('id')->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('personas')) {
            return;
        }

        Schema::table('personas', function (Blueprint $table) {
            $table->dropForeign('fk_personas_user');
        });
    }
};
