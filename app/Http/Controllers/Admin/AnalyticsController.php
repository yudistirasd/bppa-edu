<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\GoogleAnalyticsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AnalyticsController extends Controller
{
    public function index(Request $request, GoogleAnalyticsService $analytics): Response
    {
        $range = match ($request->string('range')->toString()) {
            '7d' => '7d',
            '90d' => '90d',
            default => '30d',
        };
        $forceRefresh = $request->boolean('refresh');

        $status = $analytics->getStatus();
        $report = null;
        $error = null;

        if ($status['reportingConfigured']) {
            try {
                $report = $analytics->getDashboardReport($range, $forceRefresh);
            } catch (Throwable $exception) {
                $error = $exception->getMessage();
            }
        }

        return Inertia::render('admin/Analytics', [
            'status' => $status,
            'range' => $range,
            'report' => $report,
            'error' => $error,
        ]);
    }
}
