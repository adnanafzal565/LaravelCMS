<?php

namespace App\Modules\DoctorAppointment\Controllers;

use App\Modules\DoctorAppointment\Services\LandingContent;

use Str;
use Storage;
use Validator;

// The landing page editor of the admin panel.
class LandingAdminController extends ModuleController
{
    // page shell
    public function index()
    {
        return view("DoctorAppointment::admin/landing");
    }

    // everything the editor shows
    public function fetch()
    {
        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "content" => LandingContent::all(),
        ]);
    }

    // saves ONE section. The data arrives as JSON text because it holds lists.
    public function save()
    {
        $section = (string) request()->section;

        if (!in_array($section, LandingContent::SECTIONS, true))
        {
            return $this->error("Unknown section.");
        }

        $data = json_decode((string) request()->data, true);

        if (!is_array($data))
        {
            return $this->error("The data could not be read.");
        }

        $validator = Validator::make($data, LandingContent::rules($section));

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        // validated(): only the fields that have a rule are kept
        $saved = LandingContent::save($section, $validator->validated());

        return response()->json([
            "status" => "success",
            "message" => "Saved.",
            "section" => $section,
            "data" => $saved,
        ]);
    }

    // Uploads a picture and returns the path to store in a field (it is saved with the section).
    public function image()
    {
        $validator = Validator::make(request()->all(), [
            // svg is not allowed on purpose: it can carry scripts
            "image" => "required|file|mimes:jpg,jpeg,png,webp|max:3072",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $file = request()->file("image");

        // a random name: the name the admin gave the file is not used
        $name = Str::uuid() . "." . $file->extension();

        Storage::disk("public")->putFileAs("doctor-appointment/landing", $file, $name);

        return response()->json([
            "status" => "success",
            "message" => "Uploaded.",
            "path" => LandingContent::IMAGE_PREFIX . $name,
        ]);
    }
}