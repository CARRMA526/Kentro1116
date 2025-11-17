<?php 

namespace App\Http\Controllers;

use App\Models\PlatformNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;    
use App\Models\User;
use App\Events\DomainEventFired;

class PlatformNotificationController extends Controller
{
    public function store(Request $request)
    {

        $user = $request->user();         
        if (! $user) abort(401);

        $roles = $user->getRoleNames();      
        $primerRol = $roles->first();

        if (! $user->hasRole('root')) {
        abort(403);                    
        }

        $data = $request->validate([
            'title'        => ['required','string','max:255'],
            'body'         => ['required','string','max:2000'],
            'published_at' => ['nullable','date'],
            'image'        => ['nullable','image','max:2048'],
        ]);

        $path = null;
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('notifications', 'public');
        }

        $notification = PlatformNotification::create([
        'title'        => $data['title'],
        'body'         => $data['body'],
        'published_at' => $data['published_at'] ?? now(),
        'image_path'   => $path,
        'user_id'      => $user->id,
    ]);

        event(new DomainEventFired(
        eventKey:   'notificacion.inicio',      // <- Debe existir en event_types.key
        entityType: 'PlatformNotification',
        entityId:   $notification->id,
        payload: [
            'title'       => $notification->title,
            'description' => $notification->body,
            // ajusta la ruta si tienes show; si no, deja url('/')
            'url'         => url('/'),
            'author'      => $user->name,
        ],
        severity:   'Info',                     // opcional (usa tus condiciones si aplica)
        triggeredBy:$user->id
    ));

        return back()->with('status','Notificación creada');
    }

    public function destroy(PlatformNotification $notification)
    {
        

        if ($notification->image_path) {
            Storage::disk('public')->delete($notification->image_path);
        }
        $notification->delete();

        return back()->with('status','Notificación eliminada');
    }
}   