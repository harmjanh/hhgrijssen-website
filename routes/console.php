<?php

use Illuminate\Support\Facades\Schedule;

// YouTube: video's ophalen, uitzendingen aanmaken en zichtbaarheid aanpassen
Schedule::command('youtube:sync')
    ->hourlyAt(10)
    ->between('06:00', '23:00')
    ->when(fn () => config('youtube.automation.enabled'))
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('youtube:create-broadcasts')
    ->hourlyAt(30)
    ->when(fn () => config('youtube.automation.enabled'))
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('youtube:update-pastors')
    ->everyTenMinutes()
    ->when(fn () => config('youtube.automation.enabled'))
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('youtube:download-audio')
    ->everyTenMinutes()
    ->when(fn () => config('youtube.automation.enabled'))
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('youtube:update-visibility')
    ->everyTenMinutes()
    ->when(fn () => config('youtube.automation.enabled'))
    ->withoutOverlapping()
    ->runInBackground();

// Altijd aan: ook een handmatige download zet een privévideo tijdelijk op verborgen
Schedule::command('youtube:restore-private')
    ->everyTenMinutes()
    ->withoutOverlapping()
    ->runInBackground();

// hourly sync agenda items
Schedule::command('import:ical-feeds')
    ->hourlyAt(5)
    ->between('06:00', '23:00')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('app:create-services-command')
    ->hourlyAt(15)
    ->between('06:00', '23:00')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('mollie:check-payment-status')
    ->hourlyAt(20)
    ->between('06:00', '23:00')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('mollie:check-payment-status --type=treat')
    ->hourlyAt(25)
    ->between('06:00', '23:00')
    ->withoutOverlapping()
    ->runInBackground();

// Schedule reservation reminders to run daily at 8 AM
Schedule::command('reservations:send-reminders')
    ->daily()
    ->at('08:00')
    ->withoutOverlapping()
    ->runInBackground();

// Schedule weekly reservations overview to run every Saturday at 8 AM
Schedule::command('reservations:send-weekly-overview')
    ->saturdays()
    ->at('08:00')
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('telescope:prune --hours=168')
    ->daily()
    ->at('03:00');

// Verwijder paginaweergaven ouder dan een jaar (zie App\Models\PageView::prunable)
Schedule::command('model:prune')
    ->daily()
    ->at('03:30');
