<?php

namespace App\Modules\ProjectManager\Services;

use DateTimeImmutable;

// Small helpers for the charts of the dashboard. No framework, no database.
class Series
{
    // the dates of a period: ["2026-12-01", "2026-12-02", ...] ($days of them, starting at $start)
    public static function labels(string $start, int $days): array
    {
        $first = new DateTimeImmutable($start);
        $labels = [];

        for ($i = 0; $i < $days; $i++)
        {
            $labels[] = $first->modify("+{$i} day")->format("Y-m-d");
        }

        return $labels;
    }

    // One number per day of the period. $counts_by_day is what the database gave back
    // (["2026-12-03" => 4]): days without any row become 0, so the chart has no holes.
    public static function daily(array $counts_by_day, string $start, int $days): array
    {
        return array_map(
            fn (string $day) => (int) ($counts_by_day[$day] ?? 0),
            static::labels($start, $days)
        );
    }

    // How much more (or less) than the period before, in percent.
    // null = there is nothing to compare with (the period before had 0, this one has some).
    public static function delta(int $current, int $previous): ?float
    {
        if ($previous === 0)
        {
            return $current === 0 ? 0.0 : null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}