<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\NotificationsMail\EventType;
use App\Models\NotificationsMail\EmailTemplate;


class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([
            RolesAndPermissionsSeeder::class,
            BaseDataSeeder::class,
            IncidentStatusSeeder::class,
            TestStatusSeeder::class,
            IncidentPrioritySeeder::class,
            IncidentTypeSeeder::class,
            IncidentResponsibleSeeder::class,
            IncidentFlowSeeder::class,
            //PROYECTOS
            ProjectTypesSeeder::class,
            MethodologyV1Seeder::class,
            

            // Notificaciones Mails 
            EventTypeSeeder::class,
            EmailTemplateSeeder::class,
            
            
            
            
            
            
            
            
        ]);

    }
}
