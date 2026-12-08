<?php

namespace App\Services;

use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Simple sales (paid transactions only) breakdown per day / week / month,
 * plus period-over-period comparison (today vs yesterday, etc.).
 */
class SalesReportService
{
    public function getDailyRows(int $days = 30): Collection
    {
        $end = now()->endOfDay();
        $start = now()->subDays($days)->startOfDay(); // one extra day for the first "change" value

        $totals = $this->bucketTotals($start, $end, 'Y-m-d');

        $rows = collect();
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->format('Y-m-d');
            $prevKey = $date->copy()->subDay()->format('Y-m-d');

            $rows->push($this->row($key, $key, $totals[$key] ?? null, $totals[$prevKey] ?? null));
        }

        return $rows;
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
            $label = $weekStart->format('Y-m-d').' s/d '.$weekStart->copy()->endOfWeek()->format('Y-m-d');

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

        return [
            'day' => $this->compare(
                $now->copy()->startOfDay(), $now->copy(),
                $now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()
            ),
            'week' => $this->compare(
                $now->copy()->startOfWeek(), $now->copy(),
                $now->copy()->subWeek()->startOfWeek(), $now->copy()->subWeek()->startOfWeek()->addSeconds((int) $now->copy()->startOfWeek()->diffInSeconds($now))
            ),
            'month' => $this->compare(
                $now->copy()->startOfMonth(), $now->copy(),
                $now->copy()->subMonthNoOverflow()->startOfMonth(), $now->copy()->subMonthNoOverflow()->startOfMonth()->addSeconds((int) $now->copy()->startOfMonth()->diffInSeconds($now))
            ),
        ];
    }

    private function compare(Carbon $curStart, Carbon $curEnd, Carbon $prevStart, Carbon $prevEnd): array
    {
        $current = $this->sum($curStart, $curEnd);
        $previous = $this->sum($prevStart, $prevEnd);

        return $this->delta($current, $previous) + [
            'current_label' => $curStart->format('Y-m-d').' – '.$curEnd->format('Y-m-d'),
            'previous_label' => $prevStart->format('Y-m-d').' – '.$prevEnd->format('Y-m-d'),
        ];
    }

    private function sum(Carbon $start, Carbon $end): array
    {
        $q = Transaction::query()
            ->where('payment_status', 'paid')
            ->whereBetween('transaction_at', [$start, $end]);

        return ['count' => (int) $q->count(), 'total' => (int) $q->sum('total_amount')];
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

        Transaction::query()
            ->where('payment_status', 'paid')
            ->whereBetween('transaction_at', [$start, $end])
            ->get(['id', 'transaction_at', 'total_amount'])
            ->each(function (Transaction $tx) use (&$buckets, $format): void {
                $key = $format === 'W' ? $this->weekKey($tx->transaction_at) : $tx->transaction_at->format($format);
                $buckets[$key] ??= ['count' => 0, 'total' => 0];
                $buckets[$key]['count']++;
                $buckets[$key]['total'] += (int) $tx->total_amount;
            });

        return $buckets;
    }

    private function weekKey(Carbon $date): string
    {
        return $date->copy()->startOfWeek()->format('Y-m-d');
    }
}
