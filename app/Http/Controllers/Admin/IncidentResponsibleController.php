<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class IncidentResponsibleController extends Controller
{
    public function index()
    {
        return view('admin.incident-responsibles.index');
    }
}