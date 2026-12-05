<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('inventory:expire --limit=100')->everyMinute()->withoutOverlapping(5);

Schedule::command('notifications:dispatch --limit=25')->everyMinute()->withoutOverlapping(5);

Schedule::command('queue:work database --stop-when-empty --max-jobs=10 --max-time=40 --timeout=25 --tries=3')
    ->name('foundation-database-queue')
    ->everyMinute()
    ->withoutOverlapping(5);
