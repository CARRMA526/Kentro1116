<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleStoreRequest;
use App\Http\Requests\Admin\RoleUpdateRequest;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('permissions')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get();

        return view('admin.roles.index', compact('roles','permissions'));
    }

    public function store(RoleStoreRequest $request)
    {
        $role = Role::create(['name' => $request->name, 'guard_name' => 'web']);
        if ($request->filled('permissions')) {
            $role->syncPermissions($request->permissions);
        }
        return back()->with('status', 'Rol creado.');
    }

    public function update(RoleUpdateRequest $request, Role $role)
    {
        $role->update(['name' => $request->name]);
        $role->syncPermissions($request->permissions ?? []);
        return back()->with('status', 'Rol actualizado.');
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'root') {
            return back()->with('status', 'No se puede eliminar el rol root.');
        }
        $role->delete();
        return back()->with('status', 'Rol eliminado.');
    }
}