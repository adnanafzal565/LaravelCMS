<?php

namespace App\Modules\DoctorAppointment\Services;

use App\Modules\DoctorAppointment\Models\ContentSection;

use Storage;

// The text and pictures of the landing page, in sections the admin edits one by one.
// What the admin saved is laid over the defaults below, so the page always has something to show.
class LandingContent
{
    const SECTIONS = ["general", "hero", "about", "services", "testimonials", "faq", "contact", "seo"];

    // fields that hold an uploaded picture: [section => [fields]]
    const IMAGE_FIELDS = [
        "general" => ["logo"],
        "hero" => ["image"],
        "about" => ["photo"],
    ];

    // where uploaded pictures are served from (the "public" disk, see `php artisan storage:link`)
    const IMAGE_PREFIX = "/storage/doctor-appointment/landing/";

    // per request: the page and its layout both ask for the content
    private static ?array $loaded = null;

    public static function defaults(): array
    {
        return [
            "general" => [
                "clinic_name" => "Your Clinic Name",
                "tagline" => "Caring for you and your family",
                "logo" => "",
            ],
            "hero" => [
                "heading" => "Your health is our priority",
                "subheading" => "Book your appointment online in a minute. No phone calls, no waiting in line.",
                "button_text" => "Book an appointment",
                "image" => "",
            ],
            "about" => [
                "title" => "Meet your doctor",
                "doctor_name" => "Dr. Jane Doe",
                "specialty" => "General Physician",
                "experience" => "10+ years of experience",
                "bio" => "Write a few lines about yourself, your approach to care and what patients can expect when they visit.",
                "photo" => "",
                "qualifications" => ["MBBS", "MD (Internal Medicine)"],
            ],
            "services" => [
                "title" => "Services",
                "intro" => "Everything you need, in one clinic.",
                "items" => [
                    ["title" => "General check-up", "description" => "A complete health assessment and advice.", "icon" => "fa-stethoscope"],
                    ["title" => "Follow-up visits", "description" => "Review of your treatment and test results.", "icon" => "fa-notes-medical"],
                    ["title" => "Prescriptions", "description" => "Clear, printed prescriptions and care instructions.", "icon" => "fa-pills"],
                ],
            ],
            "testimonials" => [
                "title" => "What patients say",
                "items" => [],
            ],
            "faq" => [
                "title" => "Frequently asked questions",
                "items" => [],
            ],
            "contact" => [
                "title" => "Visit the clinic",
                "phone" => "",
                "whatsapp" => "",
                "email" => "",
                "address" => "",
                "hours_note" => "",
                "map_embed_url" => "",
            ],
            "seo" => [
                "title" => "",
                "description" => "",
            ],
        ];
    }

    // Everything, ready for the page: the saved sections laid over the defaults.
    public static function all(): array
    {
        if (static::$loaded === null)
        {
            $saved = ContentSection::pluck("data", "section")->all();

            static::$loaded = static::merge(static::defaults(), $saved);
        }

        return static::$loaded;
    }

    public static function section(string $section): array
    {
        return static::all()[$section] ?? [];
    }

    // The saved sections laid over the defaults. Inside a section a saved field wins,
    // a field that was never saved keeps its default. A saved list replaces the whole default list
    // (an admin who removed every service must not get the sample ones back).
    // No database in here.
    public static function merge(array $defaults, array $saved): array
    {
        foreach ($defaults as $section => $fields)
        {
            if (isset($saved[$section]) && is_array($saved[$section]))
            {
                $defaults[$section] = array_merge($fields, $saved[$section]);
            }
        }

        return $defaults;
    }

    // the validation rules of one section (what the admin may save)
    public static function rules(string $section): array
    {
        $image = ["nullable", "string", "max:255", "regex:#^" . preg_quote(static::IMAGE_PREFIX, "#") . "[A-Za-z0-9._-]+$#"];

        return match ($section)
        {
            "general" => [
                "clinic_name" => "required|string|max:100",
                "tagline" => "nullable|string|max:160",
                "logo" => $image,
            ],
            "hero" => [
                "heading" => "required|string|max:160",
                "subheading" => "nullable|string|max:300",
                "button_text" => "required|string|max:40",
                "image" => $image,
            ],
            "about" => [
                "title" => "required|string|max:100",
                "doctor_name" => "required|string|max:100",
                "specialty" => "nullable|string|max:100",
                "experience" => "nullable|string|max:60",
                "bio" => "nullable|string|max:3000",
                "photo" => $image,
                "qualifications" => "nullable|array|max:10",
                "qualifications.*" => "required|string|max:120",
            ],
            "services" => [
                "title" => "required|string|max:100",
                "intro" => "nullable|string|max:300",
                "items" => "nullable|array|max:12",
                "items.*.title" => "required|string|max:80",
                "items.*.description" => "nullable|string|max:300",
                "items.*.icon" => ["nullable", "regex:/^fa-[a-z0-9-]+$/"],
            ],
            "testimonials" => [
                "title" => "required|string|max:100",
                "items" => "nullable|array|max:12",
                "items.*.name" => "required|string|max:80",
                "items.*.text" => "required|string|max:400",
            ],
            "faq" => [
                "title" => "required|string|max:100",
                "items" => "nullable|array|max:20",
                "items.*.question" => "required|string|max:200",
                "items.*.answer" => "required|string|max:1000",
            ],
            "contact" => [
                "title" => "required|string|max:100",
                "phone" => "nullable|string|max:40",
                "whatsapp" => "nullable|string|max:40",
                "email" => "nullable|email|max:120",
                "address" => "nullable|string|max:300",
                "hours_note" => "nullable|string|max:300",
                "map_embed_url" => "nullable|url:https|max:500",
            ],
            "seo" => [
                "title" => "nullable|string|max:70",
                "description" => "nullable|string|max:160",
            ],
            default => [],
        };
    }

    // Saves a validated section. A picture that was replaced or removed is deleted from the disk.
    public static function save(string $section, array $data): array
    {
        $row = ContentSection::where("section", $section)->first();
        $old = $row?->data ?? [];

        ContentSection::updateOrCreate(["section" => $section], ["data" => $data]);

        foreach (static::IMAGE_FIELDS[$section] ?? [] as $field)
        {
            $before = $old[$field] ?? "";

            if ($before !== "" && $before !== ($data[$field] ?? ""))
            {
                static::deleteImage($before);
            }
        }

        static::$loaded = null;

        return static::section($section);
    }

    // "/storage/doctor-appointment/landing/x.jpg" -> removes that file from the public disk
    public static function deleteImage(string $path): void
    {
        // only our own folder, whatever is in the database
        if (str_starts_with($path, static::IMAGE_PREFIX))
        {
            Storage::disk("public")->delete(substr($path, strlen("/storage/")));
        }
    }
}