<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IncidentFlow;

class IncidentFlowSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Entrada',      'description' => 'Entrada'],
            ['name' => 'Medios',       'description' => 'Medios'],
            ['name' => 'Despacho', 'description' => 'Despacho'],
        ] as $row) {
            IncidentFlow::firstOrCreate(['name' => $row['name']], $row);
        }
    }
}