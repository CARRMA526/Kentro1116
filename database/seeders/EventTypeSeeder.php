<?php

namespace Database\Seeders;


use Illuminate\Database\Seeder;
use App\Models\NotificationsMail\EventType;

class EventTypeSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['key'=>'notificacion.inicio','name'=>'Notificación de inicio'],
            ['key'=>'creacion.incidente','name'=>'Incidente creado'],
            ['key'=>'modificacion.incidente','name'=>'Incidente Modificado'],
            ['key'=>'cierre.incidente','name'=>'Incidente Cerrado'],
            ['key'=>'creacion.prueba','name'=>'Prueba creada'],
            ['key'=>'modificacion.prueba','name'=>'Prueba Modificada'],
            ['key'=>'cierre.prueba','name'=>'Prueba Cerrada'],
            ['key'=>'etiqueta.chat','name'=>'Etiquetado Chat'],
            ['key'=>'nueva.capacitacion','name'=>'Nueva Capacitación'],
            ['key'=>'nuevo.usuario','name'=>'Nuevo Usuario'],
            ['key'=>'projects.minute.share','name'=>'Envio de Acta'],
        ];
        foreach ($items as $it) {
            EventType::firstOrCreate(['key'=>$it['key']], $it);
        }
    }
}
