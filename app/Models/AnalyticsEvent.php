<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use MltStephane\LaravelAnalytics\Enums\EventType;
use MltStephane\LaravelAnalytics\Models\Event;

/**
 * App-side view of the package's analytics_events table, with the queries the
 * admin page needs on top of the package's DashboardService.
 */
class AnalyticsEvent extends Event
{
    /**
     * Distinct visitors with any activity in the last few minutes.
     */
    public static function onlineVisitors(int $minutes = 5): int
    {
        return static::query()
            ->activeSince(Carbon::now()->subMinutes($minutes))
            ->distinct()
            ->count('visitor_id');
    }

    /**
     * Pageviews and unique visitors per hour (24h) or per day, including the
     * current, still running bucket. Empty buckets are filled with zeros.
     *
     * @return Collection<int, array{label: string, pageviews: int, visitors: int}>
     */
    public static function trafficSeries(Carbon $from, Carbon $to, bool $hourly): Collection
    {
        $driver = (new static)->getConnection()->getDriverName();

        $bucket = match (true) {
            ! $hourly => 'DATE(created_at)',
            $driver === 'sqlite' => "strftime('%Y-%m-%d %H', created_at)",
            $driver === 'pgsql' => "to_char(created_at, 'YYYY-MM-DD HH24')",
            default => "DATE_FORMAT(created_at, '%Y-%m-%d %H')",
        };

        $rows = static::query()
            ->whereBetween('created_at', [$from, $to])
            ->select(DB::raw("{$bucket} as bucket"))
            ->selectRaw('SUM(CASE WHEN type = ? THEN 1 ELSE 0 END) as pageviews', [EventType::Pageview->value])
            ->selectRaw('COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('bucket')
            ->toBase()
            ->get()
            ->keyBy('bucket');

        $series = collect();
        $cursor = $hourly ? $from->copy()->startOfHour() : $from->copy()->startOfDay();

        while ($cursor->lte($to)) {
            $row = $rows->get($cursor->format($hourly ? 'Y-m-d H' : 'Y-m-d'));

            $series->push([
                'label' => $cursor->format($hourly ? 'H:00' : 'M d'),
                'pageviews' => (int) ($row->pageviews ?? 0),
                'visitors' => (int) ($row->visitors ?? 0),
            ]);

            $hourly ? $cursor->addHour() : $cursor->addDay();
        }

        return $series;
    }
}
