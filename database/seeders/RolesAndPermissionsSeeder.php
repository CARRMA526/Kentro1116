<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Role, Permission};
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /** Acciones CRUD por defecto */
    private array $crud = ['view', 'create', 'update', 'delete'];

   
    private function perms(string $module, array $actions = null): array
    {
        $actions = $actions ?? $this->crud;
        return array_map(fn ($a) => "{$module}.{$a}", $actions);
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Modulos que generarán permisos CRUD
        $modules = [
            // pagina principal para todos 
            'dashboard',

            // paginas validas para rol operador
            'incidents',
            'kpi_incidentes',
            'tests',
            'kpi_pruebas',
            'chat',
            'trainings',
            'faqs',
            'software_requests',
            'accesos_almacenes',
            'contactos_soporte',

             // Modulos  root 
            'companies',
            'warehouses',
            'roles',
            'permissions',
            'users',
            'inc_states',
            'test_statuses',
            'inc_priorities',
            'inc_types',
            'inc_assignees',
            'inc_flows',
            'tools'
        ];

        // Crear permisos CRUD por modulo
        foreach ($modules as $m) {
            foreach ($this->crud as $a) {
                Permission::findOrCreate("{$m}.{$a}", 'web');
            }
        }
        // Permisos especiales
        Permission::findOrCreate('roles.assign', 'web');

        /* ================= ROLES ================= */

        // Root: todo
        $root = Role::findOrCreate('root', 'web');
        $root->givePermissionTo(Permission::all());
        $root->fill(['description' => 'Acceso completo al sistema solo CARRMA'])->save();


        // Operador 
        $operadorVisual = Role::findOrCreate('operador', 'web');
        $operadorVisual->fill(['description' => 'Operador Almacenes'])->save();
        $operadorVisual->syncPermissions([
            ...$this->perms('dashboard', ['view']),
            ...$this->perms('incidents', ['view','create','update']),
            ...$this->perms('tests', ['view','create','update']),
            ...$this->perms('kpi_incidentes', ['view']),
            ...$this->perms('kpi_pruebas', ['view']),
            ...$this->perms('chat', ['view','create']),
            ...$this->perms('trainings', ['view']),
            ...$this->perms('faqs', ['view','create','update']),
            ...$this->perms('software_requests', ['view','create']),
            ...$this->perms('accesos_almacenes', ['view']),
            ...$this->perms('contactos_soporte', ['view']),
        ]);

        // key user 
        $keyUser = Role::findOrCreate('key_user', 'web');
        $keyUser->fill(['description' => 'Key User'])->save();
        $keyUser->syncPermissions([
            ...$this->perms('dashboard', ['view']),
            ...$this->perms('incidents', ['view','create','update']),
            ...$this->perms('tests', ['view','create','update']),
            ...$this->perms('kpi_incidentes', ['view']),
            ...$this->perms('kpi_pruebas', ['view']),
            ...$this->perms('chat', ['view']),
            ...$this->perms('trainings', ['view','create','update']),
            ...$this->perms('faqs', ['view','create','update']),
            ...$this->perms('software_requests', ['view']),
            ...$this->perms('accesos_almacenes', ['view']),
            ...$this->perms('contactos_soporte', ['view']),
        ]);

        // Consultor externo
        $consultorExterno = Role::findOrCreate('consultor_externo', 'web');
        $consultorExterno->fill(['description' => 'Consultor Externo'])->save();
        $consultorExterno->syncPermissions([
            ...$this->perms('dashboard', ['view']),
            ...$this->perms('incidents', ['view','create','update']),
            ...$this->perms('tests', ['view','create','update']),
            ...$this->perms('kpi_incidentes', ['view']),
            ...$this->perms('kpi_pruebas', ['view']),
            ...$this->perms('chat', ['view']),
            ...$this->perms('trainings', ['view']),
            ...$this->perms('faqs', ['view','create','update']),
            ...$this->perms('software_requests', ['view']),
            ...$this->perms('accesos_almacenes', ['view']),
            ...$this->perms('contactos_soporte', ['view']),
        ]);

        // proyectos
        $proyectos = Role::findOrCreate('proyectos', 'web');
        $proyectos->fill(['description' => 'Proyectos'])->save();
        $proyectos->syncPermissions([
            ...$this->perms('dashboard', ['view']),
            ...$this->perms('incidents', ['view','create','update']),
            ...$this->perms('tests', ['view','create','update']),
            ...$this->perms('kpi_incidentes', ['view']),
            ...$this->perms('kpi_pruebas', ['view']),
            ...$this->perms('chat', ['view']),
            ...$this->perms('trainings', ['view']),
            ...$this->perms('faqs', ['view','create','update']),
            ...$this->perms('software_requests', ['view']),
            ...$this->perms('accesos_almacenes', ['view']),
            ...$this->perms('contactos_soporte', ['view']),
        ]);

        // proyectos Ti
        $proyectosTi = Role::findOrCreate('proyectos_ti', 'web');
        $proyectosTi->fill(['description' => 'Proyectos TI'])->save();
        $proyectosTi->syncPermissions([
            ...$this->perms('dashboard', ['view']),
            ...$this->perms('incidents', ['view','create','update']),
            ...$this->perms('tests', ['view','create','update']),
            ...$this->perms('kpi_incidentes', ['view']),
            ...$this->perms('kpi_pruebas', ['view']),
            ...$this->perms('chat', ['view']),
            ...$this->perms('trainings', ['view']),
            ...$this->perms('faqs', ['view','create','update']),
            ...$this->perms('software_requests', ['view']),
            ...$this->perms('accesos_almacenes', ['view']),
            ...$this->perms('contactos_soporte', ['view']),
        ]);
        

        

        // Limpia caché de permisos por si cambian asignaciones
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
