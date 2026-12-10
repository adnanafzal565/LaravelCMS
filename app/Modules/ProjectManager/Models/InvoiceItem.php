<?php

namespace App\Modules\ProjectManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $table = "project_manager_invoice_items";

    protected $fillable = [
        "invoice_id", "description", "quantity", "unit_price_cents",
        "amount_cents", "time_entry_ids", "position",
    ];

    protected function casts(): array
    {
        return [
            "quantity" => "float",
            "time_entry_ids" => "array",
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}