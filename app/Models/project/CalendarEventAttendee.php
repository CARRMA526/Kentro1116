<?php

namespace App\Models\project;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class CalendarEventAttendee extends Model
{
    protected $table = 'calendar_event_attendees';
    protected $guarded = [];

    public function event() { return $this->belongsTo(CalendarEvent::class, 'event_id'); }
    public function user()  { return $this->belongsTo(User::class, 'user_id'); }
}
