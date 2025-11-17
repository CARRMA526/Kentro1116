<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class IncidentTypeController extends Controller
{
    public function index()
    {
        return view('admin.incident-types.index');
    }
}