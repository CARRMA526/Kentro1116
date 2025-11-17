<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRolesUpdateRequest;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index()
    {
        $q = request('q');
        $users = User::query()
            ->when($q, fn($qb) => $qb->where(function($w) use ($q) {
                $w->where('name','ilike',"%{$q}%")->orWhere('email','ilike',"%{$q}%");
            }))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $roles = Role::orderBy('name')->get();

        return view('admin.users.index', compact('users','roles','q'));
    }

    public function updateRoles(UserRolesUpdateRequest $request, User $user)
    {
        $user->syncRoles($request->roles ?? []);
        return back()->with('status', 'Roles del usuario actualizados.');
    }
}