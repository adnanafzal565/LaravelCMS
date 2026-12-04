<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * Loads config/data.json once per request.
 * Returns an empty array (and logs) if the file is missing or invalid,
 * so the homepage never crashes because of a typo in the JSON.
 */
class SiteData
{
    protected static ?array $data = null;

    public static function all(): array
    {
        if (static::$data !== null) {
            return static::$data;
        }

        $path = config_path('data.json');

        if (! is_file($path)) {
            Log::warning('config/data.json not found.');
            return static::$data = [];
        }

        $decoded = json_decode(file_get_contents($path), true);

        if (! is_array($decoded)) {
            Log::error('config/data.json is not valid JSON: ' . json_last_error_msg());
            return static::$data = [];
        }

        return static::$data = $decoded;
    }

    /** Dot-notation getter, e.g. SiteData::get('hero.heading', ''). */
    public static function get(string $key, mixed $default = null): mixed
    {
        return data_get(static::all(), $key, $default);
    }
}
