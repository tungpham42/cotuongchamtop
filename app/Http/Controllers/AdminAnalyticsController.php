<?php

namespace App\Http\Controllers;

use App\Models\AnalyticsEvent;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use MltStephane\LaravelAnalytics\Services\DashboardService;

/**
 * First-party site analytics (mltstephane/laravel-analytics), rendered inside
 * the admin layout. Google Analytics reports live in AdminMarketingController.
 */
class AdminAnalyticsController extends Controller
{
    protected array $periods = [
        '24h' => '24 hours',
        '7d' => '7 days',
        '30d' => '30 days',
        '90d' => '90 days',
    ];

    /** The package labels these in French. */
    protected array $labels = [
        'Ordinateur' => 'Desktop',
        'Mobile' => 'Mobile',
        'Tablette' => 'Tablet',
        '(inconnu)' => 'Unknown',
    ];

    public function index(Request $request)
    {
        $period = $request->query('period');

        if (! is_string($period) || ! isset($this->periods[$period])) {
            $period = '7d';
        }

        $data = [
            'period' => $period,
            'periods' => $this->periods,
            'report' => null,
            'series' => collect(),
            'online' => 0,
        ];

        try {
            $report = DashboardService::overview($period, 10);

            foreach (['topDevices', 'topBrowsers', 'topOs'] as $key) {
                $report[$key]->each(function ($row) {
                    $row->label = $this->labels[$row->label] ?? $row->label;
                });
            }

            $data['report'] = $report;
            $data['series'] = AnalyticsEvent::trafficSeries($report['from'], $report['to'], $period === '24h');
            $data['online'] = AnalyticsEvent::onlineVisitors();
        } catch (QueryException $e) {
            // Most likely the package migrations have not been run yet.
            report($e);
        }

        return view('admin.analytics', $data);
    }
}
