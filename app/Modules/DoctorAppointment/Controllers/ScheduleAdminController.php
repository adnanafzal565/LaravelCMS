<?php

namespace App\Modules\DoctorAppointment\Controllers;

use DateTimeZone;

use App\Modules\DoctorAppointment\Models\DayOff;
use App\Modules\DoctorAppointment\Services\ScheduleService;
use App\Modules\DoctorAppointment\Services\Slots;

use Validator;

// Schedule management in the admin panel: weekly hours, booking settings, days off.
class ScheduleAdminController extends ModuleController
{
    // page shell
    public function index()
    {
        return view("DoctorAppointment::admin/schedule");
    }

    // everything the page shows
    public function fetch()
    {
        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "hours" => ScheduleService::hours(),
            "settings" => ScheduleService::settings(),
            "days_off" => $this->days_off(),
            "slot_options" => Slots::SLOT_OPTIONS,
            "timezones" => DateTimeZone::listIdentifiers(),
            "now" => ScheduleService::now(),
        ]);
    }

    // saves the whole week. "days" arrives as JSON text: {"1": [{"start": "09:00", "end": "13:00"}], ...}
    public function save_hours()
    {
        $days = json_decode((string) request()->days, true);

        if (!is_array($days))
        {
            return $this->error("The hours could not be read.");
        }

        if ($problem = Slots::validateHours($days))
        {
            return $this->error($problem);
        }

        ScheduleService::saveHours(Slots::normalizeHours($days));

        return response()->json([
            "status" => "success",
            "message" => "The weekly hours have been saved.",
            "hours" => ScheduleService::hours(),
        ]);
    }

    public function save_settings()
    {
        $validator = Validator::make(request()->all(), ScheduleService::settingsRules());

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        return response()->json([
            "status" => "success",
            "message" => "The settings have been saved.",
            "settings" => ScheduleService::saveSettings($validator->validated()),
            "now" => ScheduleService::now(),
        ]);
    }

    public function store_day_off()
    {
        $validator = Validator::make(request()->all(), [
            "date_from" => "required|date_format:Y-m-d",
            "date_to" => "required|date_format:Y-m-d|after_or_equal:date_from",
            "reason" => "nullable|string|max:120",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        DayOff::create([
            "date_from" => request()->date_from,
            "date_to" => request()->date_to,
            "reason" => trim((string) request()->reason) ?: null,
        ]);

        return response()->json([
            "status" => "success",
            "message" => "The days off have been added.",
            "days_off" => $this->days_off(),
        ]);
    }

    public function delete_day_off()
    {
        $day_off = DayOff::find(request()->id);

        if (!$day_off)
        {
            return $this->error("Not found.");
        }

        $day_off->delete();

        return response()->json([
            "status" => "success",
            "message" => "The days off have been removed.",
            "days_off" => $this->days_off(),
        ]);
    }

    // what a patient would see on one day
    public function preview()
    {
        $validator = Validator::make(request()->all(), [
            "date" => "required|date_format:Y-m-d",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "date" => request()->date,
            ...ScheduleService::describe(request()->date),
        ]);
    }

    // the days off, the ones that are not over yet first
    private function days_off()
    {
        return DayOff::orderByDesc("date_from")
            ->limit(200)
            ->get()
            ->map(fn (DayOff $day_off) => [
                "id" => $day_off->id,
                "date_from" => $day_off->date_from->format("Y-m-d"),
                "date_to" => $day_off->date_to->format("Y-m-d"),
                "reason" => $day_off->reason,
            ])
            ->values();
    }
}