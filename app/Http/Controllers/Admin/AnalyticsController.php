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
        $requestedRange = (string) $request->query('range', '7d');
        $range = in_array($requestedRange, ['7d', '14d', '30d'], true)
            ? $requestedRange
            : '7d';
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
            'status' => [
                'trackingConfigured' => $status['trackingConfigured'],
                'reportingConfigured' => $status['reportingConfigured'],
            ],
            'range' => $range,
            'report' => $report,
            'error' => $error,
        ]);
    }
}
