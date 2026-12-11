<?php

use App\Infrastructure\Outbox\OutboxDispatcher;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Retries outbox messages not delivered right after their transaction
// (they are normally dispatched immediately after commit).
Artisan::command('siges:outbox {--limit=500 : Maximum number of messages}', function (OutboxDispatcher $dispatcher) {
    $count = $dispatcher->dispatchPending((int) $this->option('limit'));
    $this->info("{$count} outbox message(s) processed.");
})->purpose('Deliver pending outbox messages (notifications)');

Schedule::command('siges:outbox')->everyMinute()->withoutOverlapping();

// Lifecycle housekeeping ----------------------------------------------------

// Documents generated in the background: files past their retention period are deleted.
Artisan::command('siges:documents:purge', function (\App\Application\Document\DocumentGenerator $generator) {
    $this->info($generator->purgeExpired().' document(s) expired.');
})->purpose('Expire generated documents past their retention period');

// E-mails / SMS: re-queue deliveries whose job was lost (worker stopped, sync queue…)
// and those stuck in "sending" after a crash.
Artisan::command('siges:deliveries:resume', function () {
    $stuck = \App\Domain\Notification\Models\NotificationDelivery::withoutGlobalScopes()
        ->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(30))->get();
    $stuck->each(fn ($d) => $d->transitionTo('pending', 'Interrupted while sending.'));

    $pending = \App\Domain\Notification\Models\NotificationDelivery::withoutGlobalScopes()
        ->where('status', 'pending')->where('updated_at', '<', now()->subMinutes(10))->pluck('id');
    $pending->each(fn ($id) => \App\Jobs\SendNotificationDelivery::dispatch($id));
    $this->info($pending->count().' delivery(ies) re-queued, '.$stuck->count().' recovered.');
})->purpose('Re-queue pending e-mail / SMS deliveries');

Schedule::command('siges:documents:purge')->hourly();
Schedule::command('siges:deliveries:resume')->everyFiveMinutes()->withoutOverlapping();

// PostgreSQL row-level security (installed automatically after each migration).
Artisan::command('siges:rls {--off : Remove the policies}', function (\App\Infrastructure\Database\RowLevelSecurity $rls) {
    if ($this->option('off')) {
        $rls->uninstall();
        $this->warn('Row-level security removed: isolation now relies on the application only.');

        return;
    }
    $count = $rls->install();
    $this->info($count ? "Row-level security active on {$count} tables (role {$rls->role()})." : 'Row-level security is disabled (SIGES_RLS=false or not PostgreSQL).');
})->purpose('Install the PostgreSQL row-level security policies');
