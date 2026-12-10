<?php

namespace App\Modules\ProjectManager\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $table = "project_manager_invoices";

    protected $fillable = [
        "number", "client_id", "project_id", "status", "issue_date", "due_date",
        "currency", "tax_percent", "subtotal_cents", "tax_cents", "total_cents",
        "notes", "sent_at", "paid_at", "payment_note", "created_by",
    ];

    const STATUSES = ["draft", "sent", "paid", "void"];

    // currencies with two decimals (money is stored in cents)
    const CURRENCIES = ["USD", "EUR", "GBP", "AUD", "CAD", "AED", "SAR", "PKR", "INR"];

    protected function casts(): array
    {
        return [
            "issue_date" => "date:Y-m-d",
            "due_date" => "date:Y-m-d",
            "tax_percent" => "float",
            "sent_at" => "datetime",
            "paid_at" => "datetime",
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, "client_id");
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy("position");
    }

    // Managers see every invoice. A client sees only their own invoices
    // that have been sent to them (never drafts or voided ones).
    public function scopeVisibleTo(Builder $query, Member $member): Builder
    {
        if ($member->isManager())
        {
            return $query;
        }

        if ($member->role === "client")
        {
            return $query->where("client_id", $member->user_id)->whereIn("status", ["sent", "paid"]);
        }

        return $query->whereRaw("1 = 0");
    }

    // "sent" becomes "overdue" after the due date
    public function displayStatus(): string
    {
        if ($this->status === "sent" && $this->due_date->lt(now()->startOfDay()))
        {
            return "overdue";
        }

        return $this->status;
    }

    // 123456 -> "USD 1,234.56"
    public function money(int $cents): string
    {
        return $this->currency . " " . number_format($cents / 100, 2);
    }
}