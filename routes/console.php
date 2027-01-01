<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// WhatsApp (see App\Services\WhatsApp). The "scheduler" container runs them.
Artisan::command('whatsapp:send', function (App\Services\WhatsApp\Outbox $outbox) {
    $this->info($outbox->deliver(50) . ' message(s) sent');
})->purpose('Send the waiting WhatsApp messages');

Artisan::command('whatsapp:reminders', function (App\Services\WhatsApp\Notifier $notifier) {
    $this->info($notifier->reminders() . ' reminder(s) written');
})->purpose('Remind the members of their installments');

Artisan::command('whatsapp:morning', function (App\Services\WhatsApp\MorningReports $reports) {
    $this->info($reports->write() . ' message(s) written');
})->purpose('Send the collectors and treasurers the work of the day');

Artisan::command('whatsapp:period-over', function (App\Services\WhatsApp\PeriodOver $loans) {
    $this->info($loans->write() . ' message(s) written');
})->purpose('Tell the staff about the loans whose last date has passed');

Artisan::command('whatsapp:evening', function (App\Services\WhatsApp\EveningReports $reports) {
    $this->info($reports->write() . ' message(s) written');
})->purpose('Send the bosses the activity of the day');

Artisan::command('whatsapp:statements', function (App\Services\WhatsApp\Notifier $notifier) {
    $this->info($notifier->statements() . ' statement(s) written');
})->purpose('Send the members their balance');

Schedule::command('whatsapp:send')->everyMinute()->withoutOverlapping(10)->runInBackground();
Schedule::command('whatsapp:morning')->dailyAt('07:00');
Schedule::command('whatsapp:period-over')->dailyAt('07:30');
Schedule::command('whatsapp:reminders')->dailyAt('08:00');
Schedule::command('whatsapp:evening')->dailyAt('21:00')->timezone('Africa/Lubumbashi'); // GMT+2
Schedule::command('whatsapp:statements')->monthlyOn(1, '09:00');
