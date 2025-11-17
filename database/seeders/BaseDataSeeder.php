<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\{Company, Tool, Warehouse, User};
use Illuminate\Support\Facades\Hash;

class BaseDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
         // 1) Empresa central (CCU)
         $ccu = Company::firstOrCreate(
            ['name' => 'CCU'],
            ['type' => 'central', 'is_central' => true, 'description' => 'Compañía de Cervecerías Unidas']
        );

        // 2) Proveedor 
        $provA = Company::firstOrCreate(['name' => 'NetLogistik'], ['type' => 'proveedor','is_central' => false, 'description' => 'NetLogistik']);

        // 3) Herramientas
        $wms = Tool::firstOrCreate(
    ['name' => 'WMS'],
    ['description' => 'WMS SAAS', 'version' => '2024', 'is_active' => true]
);

$redes = Tool::firstOrCreate(
    ['name' => 'Redes'],
    ['description' => 'Redes', 'version' => '1.0', 'is_active' => true]
);

        $voice = Tool::firstOrCreate( ['name' => 'Voice'], ['description' => 'Voice', 'version' => '1.0', 'is_active' => true]);

        // 4) Almacenes
        $wh0 = Warehouse::firstOrCreate(['code' => 'Proyectos'], ['name' => 'Proyectos', 'status' => 'Habilitacion']);
        $wh1 = Warehouse::firstOrCreate(['code' => 'CD1500'], ['name' => 'CD PN1500', 'status' => 'Habilitacion']);
        $wh2 = Warehouse::firstOrCreate(['code' => 'TALCA'], ['name' => 'CD TALCA', 'status' => 'Habilitacion']);
        $wh3 = Warehouse::firstOrCreate(['code' => 'SANTAFE'], ['name' => 'CD SANTAFE', 'status' => 'Habilitacion']);
        $wh4 = Warehouse::firstOrCreate(['code' => 'SAUCE VIEJO'], ['name' => 'CD SAUCE VIEJO', 'status' => 'Habilitacion']);
        $wh5 = Warehouse::firstOrCreate(['code' => 'PN8000'], ['name' => 'CD PN8000', 'status' => 'Habilitacion']);


        // 5) Asignaciones empresa ↔ herramientas
        $provA->tools()->syncWithoutDetaching([$wms->id]);

        // 6) Asignaciones empresa ↔ almacenes
        $provA->warehouses()->syncWithoutDetaching([$wh1->id, $wh2->id , $wh3->id, $wh4->id, $wh5->id]);

        // 7) Herramientas por almacén
        $wh1->tools()->syncWithoutDetaching([$wms->id]);          
        $wh2->tools()->syncWithoutDetaching([$wms->id]);          
        $wh3->tools()->syncWithoutDetaching([$wms->id]);          
        $wh4->tools()->syncWithoutDetaching([$wms->id]);          
        $wh5->tools()->syncWithoutDetaching([$wms->id]);


        //  Usuario admin root 
        $admin = User::firstOrCreate(
            ['email' => 'root@ccu.cl'],
            [
                'name' => 'root',
                'password' => Hash::make('root526'),
                'company_id' => $ccu->id,
                'warehouse_id' => $wh0->id,
                'is_active' => true,
            ]
        );
        // Asigna rol root si ya tienes el seeder de roles
        try { $admin->assignRole('root'); } catch (\Throwable $e) {}

       
    }
}
