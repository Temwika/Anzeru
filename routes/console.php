<?php

use App\Jobs\ApplyPenaltiesJob;
use App\Jobs\SendDueRemindersJob;
use App\Jobs\SendOverdueNoticesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hosted demos (deploy/start.sh): seed roles and the demo institution, but only into an empty database.
Artisan::command('demo:seed-if-empty', function () {
    if (App\Models\Tenant::withoutGlobalScopes()->exists()) {
        $this->info('Data already present; not seeding.');
        return 0;
    }
    $this->call('db:seed', ['--force' => true]);
    return 0;
})->purpose('Load the demo data on a fresh database');

// cPanel cron: * * * * * cd /home/.../public_html && php artisan schedule:run >> /dev/null 2>&1
Schedule::job(ApplyPenaltiesJob::class)->hourly()->withoutOverlapping();
Schedule::job(SendDueRemindersJob::class)->hourly()->withoutOverlapping();
Schedule::job(SendOverdueNoticesJob::class)->hourly()->withoutOverlapping();
