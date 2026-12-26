<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('guardrail:expire-pending-actions')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->onOneServer();
