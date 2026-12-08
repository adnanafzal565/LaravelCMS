<?php

namespace App\Modules\ProjectManager\Models;

use DB;

// Small base class: every model sets its own $table and gets these helpers.
class Model
{
    protected static $table = "";

    public static function query()
    {
        return DB::table(static::$table);
    }

    public static function find($id)
    {
        return static::query()->where("id", $id)->first();
    }

    public static function insert(array $data)
    {
        $data["created_at"] = now()->utc();
        $data["updated_at"] = now()->utc();

        return static::query()->insertGetId($data);
    }

    public static function update($id, array $data)
    {
        $data["updated_at"] = now()->utc();

        return static::query()->where("id", $id)->update($data);
    }

    public static function delete($id)
    {
        return static::query()->where("id", $id)->delete();
    }
}
