<?php

namespace App\Http\Controllers;

use App\Enums\ExecutionStatus;
use App\Models\Execution;
use App\Support\Deployer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutionController
{
    public function index(): View
    {
        return view('history', [
            'executions' => Execution::summary()->with(['user', 'webhook'])->latest('started_at')->latest('id')->paginate(25),
            'labels' => Deployer::getSources(),
        ]);
    }

    public function show(Execution $execution): View
    {
        return view('execution', [
            'execution' => $execution,
            'label' => Deployer::getSources()->get($execution->action, $execution->action),
            'output' => $this->outputSince($execution, 0),
        ]);
    }

    /**
     * Only returns the output that the browser does not know yet.
     */
    public function output(Request $request, Execution $execution): JsonResponse
    {
        return response()->json($this->outputSince($execution, max(0, $request->integer('offset'))));
    }

    /**
     * @return array<string, mixed>
     */
    private function outputSince(Execution $execution, int $offset): array
    {
        return [
            'output' => mb_substr((string) $execution->output, $offset),
            'offset' => mb_strlen((string) $execution->output),
            'finished' => $execution->status !== ExecutionStatus::Running,
            'status' => $execution->status->label(),
            'color' => $execution->status->color(),
        ];
    }
}
