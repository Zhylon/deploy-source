<?php

namespace App\Http\Controllers;

use App\Models\Execution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutionController
{
    public function index(): View
    {
        return view('history', [
            'executions' => Execution::summary()->with(['script', 'user', 'webhook'])->latest('started_at')->latest('id')->paginate(25),
        ]);
    }

    public function show(Execution $execution): View
    {
        return view('execution', [
            'execution' => $execution,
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
            'finished' => $execution->status->isFinished(),
            'status' => $execution->status->label(),
            'color' => $execution->status->color(),
        ];
    }
}
