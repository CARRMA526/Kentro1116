<?php

namespace App\Http\Controllers;

use App\Models\PlatformNotification;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $notifications = PlatformNotification::orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->get();

        return view('dashboard', compact('notifications'));
    }
}