<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TestStatus;

class TestStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['name' => 'Creado', 'description' => 'Prueba creada'],
            ['name' => 'En Curso', 'description' => 'Prueba en curso'],
            ['name' => 'Fallida', 'description' => 'Prueba fallida'],
            ['name' => 'Ok', 'description' => 'OK'],
            ['name' => 'Reintentar', 'description' => 'Reintentar prueba'],
            ['name' => 'Pendiente validación', 'description' => 'Pendiente validación'],
            ['name' => 'Propuesta de Solución', 'description' => 'Propuesta de solución de un cambio'],
            ['name' => 'Cerrado', 'description' => 'Prueba cerrada'],
        ];

        foreach ($statuses as $s) {
            TestStatus::firstOrCreate(['name' => $s['name']], $s);
        }
    }
}