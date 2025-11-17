<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IncidentPriority;

class IncidentPrioritySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Crítica',   'description' => 'Impacto mayor, requiere atención inmediata'],
            ['name' => 'Alta',      'description' => 'Impacto alto, resolver pronto'],
            ['name' => 'Media',     'description' => 'Impacto moderado'],
            ['name' => 'Baja',      'description' => 'Impacto menor'],
        ] as $row) {
            IncidentPriority::firstOrCreate(['name' => $row['name']], $row);
        }
    }
}