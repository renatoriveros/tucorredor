<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * - CatalogosSeeder: datos base necesarios (idempotente, se puede repetir).
     * - DemoSeeder: datos ficticios de demostración (solo en entorno local).
     * - UsuariosSeeder: usuarios del equipo para iniciar sesión con RUT (solo en entorno local).
     */
    public function run(): void
    {
        $this->call(CatalogosSeeder::class);

        if (app()->environment('local', 'testing')) {
            $this->call(DemoSeeder::class);
            $this->call(UsuariosSeeder::class);
        }
    }
}
