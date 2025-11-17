<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IncidentType;

class IncidentTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Incidente desarrollo', 'description' => 'Desviaciones en desarrollo'],
            ['name' => 'Incidente estandard', 'description' => 'Incidente estandard'],
            ['name' => 'Incidente integración', 'description' => 'Incidente integración'],
            ['name' => 'Incidente redes', 'description' => 'Incidente redes'],
            ['name' => 'Otros', 'description' => 'Otros'],
        ] as $row) {
            IncidentType::firstOrCreate(['name' => $row['name']], $row);
        }
    }
}