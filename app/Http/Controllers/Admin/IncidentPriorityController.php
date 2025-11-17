<?php

namespace App\Http\Controllers\Admin;
use App\Http\Requests\Admin\PermissionStoreRequest;
use App\Http\Requests\Admin\PermissionUpdateRequest;
use Spatie\Permission\Models\Permission;

use App\Http\Controllers\Controller;

class IncidentPriorityController extends Controller
{
    public function index()
    {
       
        return view('admin.incident-priorities.index');
    }
}