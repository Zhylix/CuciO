<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Simple sales (paid transactions only) breakdown per day / week / month,
 * plus period-over-period comparison (today vs yesterday, etc.).
 */
class SalesReportService
{
    public function getDailyRows(int $days = 30): Collection
    {
        $end = now()->endOfDay();
        $start = now()->subDays(max(1, $days) - 1)->startOfDay();

        return $this->getDailyComparisonRange($start, $end);
    }

    /**
     * Build chronological daily income comparison rows where each day is compared
     * against its immediately preceding day (kemarin / H-1).
     */
    public function getDailyComparisonRange(Carbon $start, Carbon $end): Collection
    {
        $rangeStart = $start->copy()->startOfDay();
        $rangeEnd = $end->copy()->endOfDay();
        if ($rangeEnd->lt($rangeStart)) {
            $rangeEnd = $rangeStart->copy()->endOfDay();
        }

        $queryStart = $rangeStart->copy()->subDay()->startOfDay();
        $totals = $this->bucketTotals($queryStart, $rangeEnd, 'Y-m-d');
        $totalDays = max(1, (int) $rangeStart->diffInDays($rangeEnd) + 1);

        $rows = collect();
        for ($i = 0; $i < $totalDays; $i++) {
            $date = $rangeStart->copy()->addDays($i);
            $key = $date->format('Y-m-d');
            $prevKey = $date->copy()->subDay()->format('Y-m-d');

            $rows->push($this->row($key, $key, $totals[$key] ?? null, $totals[$prevKey] ?? null));
        }

        return $rows;
    }

    /**
     * Summarize daily increase vs decrease metrics for executive reporting & charts.
     *
     * @return array{
     *     total_days: int,
     *     up_days: int,
     *     down_days: int,
     *     same_days: int,
     *     total_revenue: int,
     *     total_transactions: int,
     *     average_daily: int,
     *     latest_day: ?array<string, mixed>,
     *     yesterday_day: ?array<string, mixed>,
     *     peak_day: ?array<string, mixed>,
     *     max_increase: ?array<string, mixed>,
     *     max_decrease: ?array<string, mixed>
     * }
     */
    public function getDailyMovementSummary(Collection $dailyRows): array
    {
        $values = $dailyRows->values();
        $count = $values->count();
        $totalRevenue = (int) $values->sum('total');

        $peakDay = $values
            ->filter(fn (array $r): bool => $r['total'] > 0)
            ->sortByDesc('total')
            ->first();

        $maxIncrease = $values
            ->filter(fn (array $r): bool => $r['difference'] > 0)
            ->sortByDesc('difference')
            ->first();

        $maxDecrease = $values
            ->filter(fn (array $r): bool => $r['difference'] < 0)
            ->sortBy('difference')
            ->first();

        return [
            'total_days' => $count,
            'up_days' => $values->where('trend', 'up')->count(),
            'down_days' => $values->where('trend', 'down')->count(),
            'same_days' => $values->where('trend', 'same')->count(),
            'total_revenue' => $totalRevenue,
            'total_transactions' => (int) $values->sum('transactions'),
            'average_daily' => $count > 0 ? (int) round($totalRevenue / $count) : 0,
            'latest_day' => $count > 0 ? $values->get($count - 1) : null,
            'yesterday_day' => $count > 1 ? $values->get($count - 2) : null,
            'peak_day' => $peakDay,
            'max_increase' => $maxIncrease,
            'max_decrease' => $maxDecrease,
        ];
    }

    public function getWeeklyRows(int $weeks = 12): Collection
    {
        $thisWeek = now()->startOfWeek();
        $start = $thisWeek->copy()->subWeeks($weeks);
        $totals = $this->bucketTotals($start, now()->endOfWeek(), 'W');

        $rows = collect();
        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = $thisWeek->copy()->subWeeks($i);
            $prevStart = $weekStart->copy()->subWeek();
            $label = $weekStart->format('Y-m-d').' '.__('reports.to').' '.$weekStart->copy()->endOfWeek()->format('Y-m-d');

            $rows->push($this->row(
                $weekStart->format('Y-m-d'),
                $label,
                $totals[$this->weekKey($weekStart)] ?? null,
                $totals[$this->weekKey($prevStart)] ?? null
            ));
        }

        return $rows;
    }

    public function getMonthlyRows(int $months = 12): Collection
    {
        $thisMonth = now()->startOfMonth();
        $start = $thisMonth->copy()->subMonths($months);
        $totals = $this->bucketTotals($start, now()->endOfMonth(), 'Y-m');

        $rows = collect();
        for ($i = $months - 1; $i >= 0; $i--) {
            $month = $thisMonth->copy()->subMonthsNoOverflow($i);
            $key = $month->format('Y-m');
            $prevKey = $month->copy()->subMonthNoOverflow()->format('Y-m');

            $rows->push($this->row($key, $key, $totals[$key] ?? null, $totals[$prevKey] ?? null));
        }

        return $rows;
    }

    /**
     * Compare current period against the previous one.
     * "Fair" comparison for week/month: previous period is cut at the same elapsed point.
     */
    public function getComparisons(): array
    {
        $now = now();

        $periods = [
            'day' => [
                'cur_start' => $now->copy()->startOfDay(),
                'cur_end' => $now->copy(),
                'prev_start' => $now->copy()->subDay()->startOfDay(),
                'prev_end' => $now->copy()->subDay()->endOfDay(),
            ],
            'week' => [
                'cur_start' => $now->copy()->startOfWeek(),
                'cur_end' => $now->copy(),
                'prev_start' => $now->copy()->subWeek()->startOfWeek(),
                'prev_end' => $now->copy()->subWeek()->startOfWeek()->addSeconds((int) $now->copy()->startOfWeek()->diffInSeconds($now)),
            ],
            'month' => [
                'cur_start' => $now->copy()->startOfMonth(),
                'cur_end' => $now->copy(),
                'prev_start' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
                'prev_end' => $now->copy()->subMonthNoOverflow()->startOfMonth()->addSeconds((int) $now->copy()->startOfMonth()->diffInSeconds($now)),
            ],
        ];

        $minStart = collect($periods)
            ->flatMap(fn (array $p) => [$p['cur_start'], $p['prev_start']])
            ->min();

        $bindings = [];
        $selects = [];

        foreach ($periods as $key => $p) {
            foreach (['cur', 'prev'] as $side) {
                $s = $p["{$side}_start"]->toDateTimeString();
                $e = $p["{$side}_end"]->toDateTimeString();
                $selects[] = "SUM(CASE WHEN transaction_at >= ? AND transaction_at <= ? THEN 1 ELSE 0 END) as {$key}_{$side}_count";
                $bindings[] = $s;
                $bindings[] = $e;
                $selects[] = "COALESCE(SUM(CASE WHEN transaction_at >= ? AND transaction_at <= ? THEN total_amount ELSE 0 END), 0) as {$key}_{$side}_total";
                $bindings[] = $s;
                $bindings[] = $e;
            }
        }

        $row = Transaction::query()
            ->where('payment_status', 'paid')
            ->whereBetween('transaction_at', [$minStart, $now])
            ->selectRaw(implode(', ', $selects), $bindings)
            ->first();

        $result = [];
        foreach ($periods as $key => $p) {
            $current = [
                'count' => (int) ($row->{"{$key}_cur_count"} ?? 0),
                'total' => (int) ($row->{"{$key}_cur_total"} ?? 0),
            ];
            $previous = [
                'count' => (int) ($row->{"{$key}_prev_count"} ?? 0),
                'total' => (int) ($row->{"{$key}_prev_total"} ?? 0),
            ];

            $result[$key] = $this->delta($current, $previous) + [
                'current_label' => $p['cur_start']->format('Y-m-d').' – '.$p['cur_end']->format('Y-m-d'),
                'previous_label' => $p['prev_start']->format('Y-m-d').' – '.$p['prev_end']->format('Y-m-d'),
            ];
        }

        return $result;
    }

    /**
     * @param  array{count:int,total:int}  $current
     * @param  array{count:int,total:int}  $previous
     */
    private function delta(array $current, array $previous): array
    {
        $diff = $current['total'] - $previous['total'];
        $percent = $previous['total'] > 0 ? round($diff / $previous['total'] * 100, 1) : null;

        return [
            'current' => $current['total'],
            'current_count' => $current['count'],
            'previous' => $previous['total'],
            'previous_count' => $previous['count'],
            'difference' => $diff,
            'percent' => $percent,
            'trend' => $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'same'),
        ];
    }

    private function row(string $key, string $label, ?array $bucket, ?array $prevBucket): array
    {
        $current = ['count' => (int) ($bucket['count'] ?? 0), 'total' => (int) ($bucket['total'] ?? 0)];
        $previous = ['count' => (int) ($prevBucket['count'] ?? 0), 'total' => (int) ($prevBucket['total'] ?? 0)];

        return ['key' => $key, 'label' => $label, 'transactions' => $current['count'], 'total' => $current['total']]
            + $this->delta($current, $previous);
    }

    /**
     * @return array<string, array{count:int,total:int}>
     */
    private function bucketTotals(Carbon $start, Carbon $end, string $format): array
    {
        $buckets = [];

        $dailyRows = Transaction::query()
            ->where('payment_status', 'paid')
            ->whereBetween('transaction_at', [$start, $end])
            ->selectRaw('DATE(transaction_at) as dt, COUNT(*) as tx_count, COALESCE(SUM(total_amount), 0) as total_amount')
            ->groupBy(DB::raw('DATE(transaction_at)'))
            ->get();

        foreach ($dailyRows as $row) {
            $dt = (string) ($row->dt ?? '');
            if ($dt === '') {
                continue;
            }

            $key = match ($format) {
                'Y-m-d' => $dt,
                'Y-m' => substr($dt, 0, 7),
                'W' => $this->weekKey(Carbon::parse($dt)),
                default => Carbon::parse($dt)->format($format),
            };

            $buckets[$key] ??= ['count' => 0, 'total' => 0];
            $buckets[$key]['count'] += (int) $row->tx_count;
            $buckets[$key]['total'] += (int) $row->total_amount;
        }

        return $buckets;
    }

    private function weekKey(Carbon $date): string
    {
        return $date->copy()->startOfWeek()->format('Y-m-d');
    }
}
