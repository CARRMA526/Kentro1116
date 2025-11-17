<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Observers\ProjectTaskObserver;
use App\Models\project\ProjectTask;
use Carbon\Carbon;
use Illuminate\Support\Facades\Event;
use App\Events\DomainEventFired;
use App\Listeners\ProcessDomainEvent;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        ProjectTask::observe(ProjectTaskObserver::class);

        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_CL.UTF-8');

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
            
            // Asegurar que el servidor reconoce HTTPS
            $this->app['request']->server->set('HTTPS', 'on');
        }
    

    

    }
}
