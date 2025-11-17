<?php
require __DIR__.'/vendor/autoload.php';
 = require __DIR__.'/bootstrap/app.php';
 = ->make(Illuminate\Contracts\Console\Kernel::class);
->bootstrap();
 = App\Models\User::first();
if (!) {
    echo "No users\n";
    exit;
}
echo "User: {->email}\n";
echo "Roles: ".implode(', ', ->roles->pluck('name')->toArray())."\n";
