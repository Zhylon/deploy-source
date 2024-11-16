<?php

namespace App\Http\Controllers;

use App\Models\Execution;
use App\Support\Deployer;
use Illuminate\View\View;

class HistoryController
{
    public function __invoke(): View
    {
        return view('history', [
            'executions' => Execution::with(['user', 'webhook'])->latest('started_at')->latest('id')->paginate(25),
            'labels' => Deployer::getSources(),
        ]);
    }
}
