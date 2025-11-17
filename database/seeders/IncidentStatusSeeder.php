<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\IncidentStatus;

class IncidentStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['name' => 'Creado', 'description' => 'Incidente recién reportado'],
            ['name' => 'En Tratamiento', 'description' => 'Se está tratando el incidente'],
            ['name' => 'Escalado', 'description' => 'Incidente escala para su rapida resolución'],
            ['name' => 'Mejora', 'description' => 'Mejora a una funcionalidad'],
            ['name' => 'Trasferido', 'description' => 'Incidente Trasferido a otro responsable'],
            ['name' => 'Atención de Cliente', 'description' => 'Incidente atendido por el cliente'],
            ['name' => 'Propuesta de Solución', 'description' => 'Propuesta de solución para el incidente'],
            ['name' => 'Cerrado', 'description' => 'Incidente resuelto'],
        ];

        foreach ($statuses as $s) {
            IncidentStatus::firstOrCreate(['name' => $s['name']], $s);
        }
    }
}