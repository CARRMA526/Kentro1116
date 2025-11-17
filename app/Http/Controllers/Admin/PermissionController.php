<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PermissionStoreRequest;
use App\Http\Requests\Admin\PermissionUpdateRequest;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::orderBy('name')->get();
        return view('admin.permissions.index', compact('permissions'));
    }

    public function store(PermissionStoreRequest $request)
    {
        Permission::create(['name' => $request->name, 'guard_name' => 'web']);
        return back()->with('status', 'Permiso creado.');
    }

    public function update(PermissionUpdateRequest $request, Permission $permission)
    {
        $permission->update(['name' => $request->name]);
        return back()->with('status', 'Permiso actualizado.');
    }

    public function destroy(Permission $permission)
    {
        $permission->delete();
        return back()->with('status', 'Permiso eliminado.');
    }
}