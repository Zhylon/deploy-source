<?php

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Schedule;

// All commands of the application are located in app/Console/Commands.

Schedule::command('model:prune', ['--model' => [ActivityLog::class]])->daily();
