<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class IncidentFlowController extends Controller
{
    public function index()
    {
        return view('admin.incident-flows.index');
    }
}