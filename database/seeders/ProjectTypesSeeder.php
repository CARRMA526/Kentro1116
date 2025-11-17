<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProjectTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
    ['key' => 'implementation', 'name' => 'Implementación', 'description' => 'Implementación de soluciones (WMS, TMS, ERP, etc.)'],
    ['key' => 'integration',    'name' => 'Integración',    'description' => 'Integraciones entre sistemas (BY, SAP B1, KiSoft One, WSO2,etc)'],
    ['key' => 'analytics',      'name' => 'Analítica/IA',   'description' => 'Proyectos de analítica, IA/ML, KPIs y tableros'],
    ['key' => 'process',        'name' => 'Mejora de Proceso', 'description' => 'Optimización Lean/CCPM/Six Sigma'],
    ['key' => 'training',       'name' => 'Capacitación',   'description' => 'Formación y gestión del cambio'],
    ['key' => 'migration',      'name' => 'Migración',      'description' => 'Migración de sistemas, datos o infraestructura tecnológica'],
    ['key' => 'digitalization', 'name' => 'Digitalización', 'description' => 'Transformación de procesos manuales a digitales'],
    ['key' => 'compliance',     'name' => 'Cumplimiento Normativo', 'description' => 'Adaptación a normativas legales, aduaneras o de seguridad'],
    ['key' => 'innovation',     'name' => 'Innovación',     'description' => 'Proyectos de innovación tecnológica o logística (IA, NFC,RFID, etc.)'],
    ['key' => 'infrastructure', 'name' => 'Infraestructura', 'description' => 'Construcción o mejora de instalaciones físicas y tecnológicas'],
    ['key' => 'data',           'name' => 'Gobernanza de Datos', 'description' => 'Limpieza, centralización y calidad de datos logísticos'],
    ['key' => 'support',        'name' => 'Soporte Operativo', 'description' => 'Proyectos de soporte técnico, mantenimiento y asistencia'],
    ['key' => 'collaboration',  'name' => 'Colaboración Externa', 'description' => 'Proyectos con proveedores, clientes o socios estratégicos'],
    ['key' => 'communication',  'name' => 'Comunicación',   'description' => 'Sistemas de notificación, alertas y portales informativos'],
    ['key' => 'monitoring',     'name' => 'Monitoreo y Trazabilidad', 'description' => 'Seguimiento de productos, flotas o procesos logísticos'],
    ['key' => 'optimization',   'name' => 'Optimización de Recursos', 'description' => 'Reducción de costos, tiempos y uso de recursos'],
    ['key' => 'testing',        'name' => 'Validación y QA', 'description' => 'Pruebas funcionales, automatizadas y auditorías de calidad'],
    ['key' => 'change',         'name' => 'Gestión del Cambio', 'description' => 'Acompañamiento en la adopción de nuevas soluciones'],
    ['key' => 'strategy',       'name' => 'Estrategia y Portafolio', 'description' => 'Proyectos alineados con objetivos organizacionales'],
]
;

        foreach ($types as $t) {
            DB::table('project_types')->updateOrInsert(
                ['key' => $t['key']],
                ['name' => $t['name'], 'description' => $t['description'], 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }
}
