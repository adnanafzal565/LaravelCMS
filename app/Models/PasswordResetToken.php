<?php

namespace App\Models;

use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

// Rows of the password_reset_tokens table (used by "Forgot password" and by invitations).
// A token stops working after config("auth.passwords.users.expire") minutes (60 by default).
class PasswordResetToken extends Model
{
    protected $table = "password_reset_tokens";

    // this table has no "id" column and no "updated_at" column
    protected $primaryKey = "email";
    public $incrementing = false;
    protected $keyType = "string";
    const UPDATED_AT = null;

    protected $fillable = ["email", "token"];

    public static function expiryMinutes(): int
    {
        return (int) config("auth.passwords.users.expire", 60);
    }

    // e.g. "1 hour", used in emails
    public static function expiryForHumans(): string
    {
        return CarbonInterval::minutes(static::expiryMinutes())->cascade()->forHumans();
    }

    // creates a fresh token for the email (removing any older one) and returns it
    public static function issue(string $email): string
    {
        static::where("email", $email)->delete();

        $token = Str::random(60);

        static::create(["email" => $email, "token" => $token]);

        return $token;
    }

    public static function findByToken(string $email, string $token): ?self
    {
        return static::where("email", $email)->where("token", $token)->first();
    }

    public function isExpired(): bool
    {
        return !$this->created_at
            || $this->created_at->lt(now()->subMinutes(static::expiryMinutes()));
    }
}
