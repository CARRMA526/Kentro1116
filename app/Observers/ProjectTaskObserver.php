<?php

namespace App\Observers;

use App\Models\project\ProjectTask;
use App\Models\project\CalendarEvent;

class ProjectTaskObserver
{
    public function created(ProjectTask $task): void  { CalendarEvent::upsertFromTask($task); }
    public function updated(ProjectTask $task): void  { CalendarEvent::upsertFromTask($task); }
    public function deleted(ProjectTask $task): void  { CalendarEvent::deleteForTask($task); }
    public function restored(ProjectTask $task): void { CalendarEvent::upsertFromTask($task); }
}