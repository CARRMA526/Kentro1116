<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class IncidentController extends Controller
{
    public function index()
    {
        return view('admin.incidents.index');
    }
}