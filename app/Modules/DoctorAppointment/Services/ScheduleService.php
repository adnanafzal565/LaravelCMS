<?php

namespace App\Modules\DoctorAppointment\Services;

use Carbon\Carbon;
use DateTimeZone;
use Illuminate\Validation\Rule;

use App\Modules\DoctorAppointment\Models\DayOff;
use App\Modules\DoctorAppointment\Models\Setting;
use App\Modules\DoctorAppointment\Models\WorkingHour;

use DB;

// The doctor's schedule: weekly hours, days off and the booking settings, read from the database.
// The rules themselves (which slots exist on a day) are in Slots, which has no database.
class ScheduleService
{
    const SETTINGS_KEY = "schedule";

    public static function defaults(): array
    {
        return [
            // how long one appointment is
            "slot_minutes" => 30,
            // how far ahead a patient can book
            "booking_days_ahead" => 30,
            // a patient cannot book something that starts sooner than this
            "min_notice_hours" => 2,
            // a booking is confirmed at once (otherwise the doctor confirms it)
            "auto_confirm" => true,
            // the clinic's own time: all times in the schedule and in appointments use it
            "timezone" => config("app.timezone"),
        ];
    }

    public static function settings(): array
    {
        $saved = Setting::where("key", static::SETTINGS_KEY)->value("value");

        return array_merge(static::defaults(), is_array($saved) ? $saved : []);
    }

    public static function settingsRules(): array
    {
        return [
            "slot_minutes" => ["required", "integer", Rule::in(Slots::SLOT_OPTIONS)],
            "booking_days_ahead" => "required|integer|min:1|max:365",
            "min_notice_hours" => "required|integer|min:0|max:168",
            "auto_confirm" => "required|boolean",
            "timezone" => ["required", Rule::in(DateTimeZone::listIdentifiers())],
        ];
    }

    // saves already validated settings
    public static function saveSettings(array $data): array
    {
        $clean = [
            "slot_minutes" => (int) $data["slot_minutes"],
            "booking_days_ahead" => (int) $data["booking_days_ahead"],
            "min_notice_hours" => (int) $data["min_notice_hours"],
            "auto_confirm" => filter_var($data["auto_confirm"], FILTER_VALIDATE_BOOLEAN),
            "timezone" => $data["timezone"],
        ];

        Setting::updateOrCreate(["key" => static::SETTINGS_KEY], ["value" => $clean]);

        return static::settings();
    }

    // the weekly hours: [weekday => [["start" => "09:00", "end" => "13:00"], ...]] (weekdays without shifts are missing)
    public static function hours(): array
    {
        return WorkingHour::orderBy("weekday")
            ->orderBy("start_time")
            ->get()
            ->groupBy("weekday")
            ->map(fn ($rows) => $rows->map(fn ($row) => [
                "start" => substr($row->start_time, 0, 5),
                "end" => substr($row->end_time, 0, 5),
            ])->values()->all())
            ->all();
    }

    // replaces the whole week (already validated and normalized by Slots)
    public static function saveHours(array $days): void
    {
        DB::transaction(function () use ($days) {
            WorkingHour::query()->delete();

            foreach ($days as $weekday => $shifts)
            {
                foreach ($shifts as $shift)
                {
                    WorkingHour::create([
                        "weekday" => $weekday,
                        "start_time" => $shift["start"],
                        "end_time" => $shift["end"],
                    ]);
                }
            }
        });
    }

    // The clinic's current time "2026-12-21 10:10". Everything in the schedule is in this timezone.
    public static function now(): string
    {
        return Carbon::now(static::settings()["timezone"])->format("Y-m-d H:i");
    }

    // the period of days off that includes this date, or null
    public static function dayOff(string $date): ?DayOff
    {
        return DayOff::where("date_from", "<=", $date)->where("date_to", ">=", $date)->first();
    }

    // Appointments that already take time on this day: [["start" => "09:30", "end" => "10:00"], ...]
    // (Booking is built in the next stage; until then nothing is booked.)
    public static function booked(string $date): array
    {
        return [];
    }

    // the free slots a patient can choose on this day
    public static function slotsFor(string $date): array
    {
        $settings = static::settings();

        return Slots::generate(
            $date,
            static::hours()[Slots::weekdayOf($date)] ?? [],
            $settings["slot_minutes"],
            static::booked($date),
            static::now(),
            $settings["min_notice_hours"] * 60,
            $settings["booking_days_ahead"],
            static::dayOff($date) !== null
        );
    }

    // What a patient would see on this day, in words (for the preview in the admin panel):
    // ["state" => "open" | "closed", "message" => "...", "slots" => [...]]
    public static function describe(string $date): array
    {
        $settings = static::settings();
        $today = substr(static::now(), 0, 10);
        $last_day = Carbon::parse($today)->addDays($settings["booking_days_ahead"])->format("Y-m-d");
        $weekday = Slots::weekdayOf($date);
        $shifts = static::hours()[$weekday] ?? [];
        $off = static::dayOff($date);

        $closed = fn (string $message) => ["state" => "closed", "message" => $message, "slots" => []];

        if ($date < $today)
        {
            return $closed("This day is in the past.");
        }

        if ($date > $last_day)
        {
            return $closed("Patients can only book up to " . $settings["booking_days_ahead"] . " days ahead.");
        }

        if ($off)
        {
            return $closed("Day off" . ($off->reason ? ": " . $off->reason : "") . ".");
        }

        if (count($shifts) === 0)
        {
            return $closed("The doctor does not work on " . Slots::DAY_NAMES[$weekday] . "s.");
        }

        $slots = static::slotsFor($date);

        if (count($slots) === 0)
        {
            return $closed("There is no free time left on this day.");
        }

        return ["state" => "open", "message" => count($slots) . " free " . (count($slots) === 1 ? "slot" : "slots") . ".", "slots" => $slots];
    }

    // The opening hours for the website, one line per weekday. Empty until the doctor has set any hours.
    public static function weeklySummary(): array
    {
        $hours = static::hours();

        return count($hours) > 0 ? Slots::summary($hours) : [];
    }
}