<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IncidentResponsible;

class IncidentResponsibleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'BY PDC',      'description' => 'Middleware'],
            ['name' => 'BY WMS',  'description' => 'WMS'],
            ['name' => 'C. Center',   'description' => 'CENTER'],
            ['name' => 'CCU TI',       'description' => 'Equipo de TI'],
            ['name' => 'NetLogistik',       'description' => 'NetLogistik'],
            ['name' => 'Operaciones',       'description' => 'Operaciones'],
            ['name' => 'Redes',       'description' => 'Redes'],
        ] as $row) {
            IncidentResponsible::firstOrCreate(['name' => $row['name']], $row);
        }
    }
}