<?php

namespace App\Modules\ProjectManager\Services;

// PREMIUM: the arithmetic of an invoice.
// Money is kept in cents (whole numbers) so there are no 0.1 + 0.2 surprises.
// The browser shows a live preview with the same rules (Math.round).
class InvoiceMath
{
    // "19.99" -> 1999
    public static function toCents($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    // $items: [["quantity" => 1.5, "unit_price" => "19.99"], ...]
    // returns the cents of every line, plus subtotal, tax and total
    public static function calculate(array $items, $tax_percent): array
    {
        $lines = [];
        $subtotal_cents = 0;

        foreach ($items as $item)
        {
            $unit_price_cents = static::toCents($item["unit_price"]);
            $amount_cents = (int) round(((float) $item["quantity"]) * $unit_price_cents);

            $lines[] = [
                "unit_price_cents" => $unit_price_cents,
                "amount_cents" => $amount_cents,
            ];

            $subtotal_cents += $amount_cents;
        }

        $tax_cents = (int) round($subtotal_cents * ((float) $tax_percent) / 100);

        return [
            "lines" => $lines,
            "subtotal_cents" => $subtotal_cents,
            "tax_cents" => $tax_cents,
            "total_cents" => $subtotal_cents + $tax_cents,
        ];
    }
}