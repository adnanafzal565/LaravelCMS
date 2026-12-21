<?php

namespace App\Modules\DoctorAppointment\Services;

use DateTimeImmutable;

// The rules of the doctor's schedule, as plain PHP: which times are valid, and which
// appointment slots a patient can pick on a day. No framework, no database in here
// (ScheduleService gathers the data and hands it to these functions).
//
// Times are "HH:MM" in the clinic's own timezone. Weekdays are numbered like ISO-8601:
// 1 = Monday ... 7 = Sunday.
class Slots
{
    const DAY_NAMES = [1 => "Monday", 2 => "Tuesday", 3 => "Wednesday", 4 => "Thursday", 5 => "Friday", 6 => "Saturday", 7 => "Sunday"];

    // the lengths of an appointment the doctor can choose from (minutes)
    const SLOT_OPTIONS = [10, 15, 20, 30, 45, 60];

    // a doctor may work, say, a morning and an evening shift; four is plenty
    const MAX_SHIFTS = 4;

    // "09:30" -> 570. -1 when it is not a valid time.
    public static function toMinutes(string $time): int
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $time, $parts))
        {
            return -1;
        }

        return (int) $parts[1] * 60 + (int) $parts[2];
    }

    // 570 -> "09:30"
    public static function toTime(int $minutes): string
    {
        return sprintf("%02d:%02d", intdiv($minutes, 60), $minutes % 60);
    }

    // "2026-12-21" -> 1 (Monday)
    public static function weekdayOf(string $date): int
    {
        return (int) (new DateTimeImmutable($date))->format("N");
    }

    // Is this weekly schedule allowed? $days is [weekday => [["start" => "09:00", "end" => "13:00"], ...]].
    // Returns the first problem as a sentence, or null when everything is fine.
    public static function validateHours(array $days): ?string
    {
        foreach ($days as $weekday => $shifts)
        {
            if (!is_numeric($weekday) || (int) $weekday < 1 || (int) $weekday > 7)
            {
                return "Unknown day of the week.";
            }

            $name = static::DAY_NAMES[(int) $weekday];

            if (!is_array($shifts))
            {
                return $name . ": the shifts could not be read.";
            }

            if (count($shifts) > static::MAX_SHIFTS)
            {
                return $name . " can have up to " . static::MAX_SHIFTS . " shifts.";
            }

            $parsed = [];

            foreach ($shifts as $shift)
            {
                $start = static::toMinutes((string) ($shift["start"] ?? ""));
                $end = static::toMinutes((string) ($shift["end"] ?? ""));

                if ($start < 0 || $end < 0)
                {
                    return $name . ": use times like 09:00.";
                }

                if ($start >= $end)
                {
                    return $name . ": a shift must end after it starts.";
                }

                $parsed[] = [$start, $end];
            }

            usort($parsed, fn ($a, $b) => $a[0] <=> $b[0]);

            for ($i = 1; $i < count($parsed); $i++)
            {
                if ($parsed[$i][0] < $parsed[$i - 1][1])
                {
                    return $name . ": the shifts must not overlap.";
                }
            }
        }

        return null;
    }

    // The same schedule, cleaned up: weekdays without shifts are left out, shifts are in time order.
    // (Call validateHours() first.)
    public static function normalizeHours(array $days): array
    {
        $clean = [];

        foreach ($days as $weekday => $shifts)
        {
            $list = [];

            foreach ($shifts as $shift)
            {
                $list[] = [
                    "start" => static::toTime(static::toMinutes($shift["start"])),
                    "end" => static::toTime(static::toMinutes($shift["end"])),
                ];
            }

            usort($list, fn ($a, $b) => $a["start"] <=> $b["start"]);

            if (count($list) > 0)
            {
                $clean[(int) $weekday] = $list;
            }
        }

        ksort($clean);

        return $clean;
    }

    // The free appointment slots of one day.
    //   $date               "2026-12-21"
    //   $shifts             the working hours of that weekday: [["start" => "09:00", "end" => "13:00"], ...]
    //   $slot_minutes       how long an appointment is
    //   $booked             appointments that already take time: [["start" => "09:30", "end" => "10:00"], ...]
    //   $now                the clinic's current time, "2026-12-20 18:45"
    //   $min_notice_minutes a patient cannot book something that starts sooner than this from now
    //   $days_ahead         ... or further away than this many days
    //   $day_off            the doctor is away that day
    // Returns [["start" => "09:00", "end" => "09:30"], ...] in time order.
    public static function generate(
        string $date, array $shifts, int $slot_minutes, array $booked,
        string $now, int $min_notice_minutes, int $days_ahead, bool $day_off
    ): array {
        if ($day_off || $slot_minutes < 1)
        {
            return [];
        }

        $today = substr($now, 0, 10);

        if ($date < $today)
        {
            return [];
        }

        $last_day = (new DateTimeImmutable($today))->modify("+{$days_ahead} day")->format("Y-m-d");

        if ($date > $last_day)
        {
            return [];
        }

        // the first moment a patient may still choose: "now" plus the notice
        $earliest = (new DateTimeImmutable($now))->modify("+{$min_notice_minutes} minutes")->format("Y-m-d H:i");

        $taken = array_map(
            fn ($item) => [static::toMinutes($item["start"]), static::toMinutes($item["end"])],
            $booked
        );

        $slots = [];

        foreach ($shifts as $shift)
        {
            $shift_start = static::toMinutes($shift["start"]);
            $shift_end = static::toMinutes($shift["end"]);

            // only whole slots: 09:00-10:00 with 45 minute slots has room for one
            for ($start = $shift_start; $start + $slot_minutes <= $shift_end; $start += $slot_minutes)
            {
                $end = $start + $slot_minutes;

                if ($date . " " . static::toTime($start) < $earliest)
                {
                    continue;
                }

                // two periods overlap when each starts before the other ends
                foreach ($taken as [$taken_start, $taken_end])
                {
                    if ($start < $taken_end && $taken_start < $end)
                    {
                        continue 2;
                    }
                }

                $slots[] = ["start" => static::toTime($start), "end" => static::toTime($end)];
            }
        }

        usort($slots, fn ($a, $b) => $a["start"] <=> $b["start"]);

        return $slots;
    }

    // The opening hours as lines of text, one per weekday, Monday first:
    // [["day" => "Monday", "text" => "09:00 - 13:00, 16:00 - 20:00"], ["day" => "Sunday", "text" => "Closed"], ...]
    public static function summary(array $days): array
    {
        $lines = [];

        foreach (static::DAY_NAMES as $weekday => $name)
        {
            $text = implode(", ", array_map(fn ($shift) => $shift["start"] . " - " . $shift["end"], $days[$weekday] ?? []));

            $lines[] = ["day" => $name, "text" => $text !== "" ? $text : "Closed"];
        }

        return $lines;
    }
}