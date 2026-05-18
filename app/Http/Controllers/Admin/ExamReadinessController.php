<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ExamReadinessService;
use Illuminate\Http\Request;
use Inertia\Response;

class ExamReadinessController extends Controller
{
    public function __invoke(Request $request, ExamReadinessService $readiness): Response
    {
        return inertia('Admin/ExamReadiness/Index', [
            'sessions' => $readiness->sessionsFor($request->user()),
            'system' => $readiness->systemStatus(),
        ]);
    }
}
