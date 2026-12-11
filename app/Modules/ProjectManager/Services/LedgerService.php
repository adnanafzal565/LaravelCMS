<?php

namespace App\Modules\ProjectManager\Services;

use App\Modules\ProjectManager\Models\Invoice;

// The ledger of a client: every invoice that was sent to them (money they owe)
// and every payment received (money they paid), with a running balance.
// One ledger per currency, because amounts in different currencies cannot be added up.
//
// A positive balance means the client owes money, a negative one means they have credit.
//
// FREE:    invoices, and invoices marked as paid.
// PREMIUM: the premium class AdvancedLedger adds recorded payments (also partial ones),
//          credit notes and extra charges, see advanced().
class LedgerService
{
    // the order of entries that happen on the same day
    const ORDER = ["invoice" => 0, "charge" => 1, "payment" => 2, "credit" => 2];

    // The premium class that adds payments, credit notes and charges, or null in the free edition.
    // Its methods are static: $class::entries(...), $class::paidByInvoice(...), ...
    public static function advanced(): ?string
    {
        $class = \App\Modules\ProjectManager\Premium\Services\AdvancedLedger::class;

        return has_premium("project_manager", "ledger-reports") && class_exists($class) ? $class : null;
    }

    // the ledgers of one client: [["currency" => "USD", "entries" => [...], "balance_cents" => ...], ...]
    public static function forClient(int $client_id): array
    {
        $advanced = static::advanced();

        // premium: how much was paid on each invoice (invoice id => cents)
        $paid_by_invoice = $advanced ? $advanced::paidByInvoice($client_id) : [];

        $invoices = Invoice::where("client_id", $client_id)
            ->whereIn("status", ["sent", "paid"])
            ->orderBy("issue_date")
            ->orderBy("id")
            ->get();

        $rows = [];
        $overdue = [];

        foreach ($invoices as $invoice)
        {
            $paid = (int) ($paid_by_invoice[$invoice->id] ?? 0);

            // the client owes the invoice total from its issue date
            $rows[] = static::row("invoice", $invoice->issue_date->format("Y-m-d"), "Invoice " . $invoice->number,
                $invoice->currency, $invoice->total_cents, 0, [
                    "invoice_id" => $invoice->id,
                    "invoice_number" => $invoice->number,
                ]);

            if ($invoice->status === "paid")
            {
                // what is not covered by recorded payments was settled when the invoice was marked as paid
                $rest = $invoice->total_cents - $paid;

                if ($rest > 0)
                {
                    $rows[] = static::row("payment", ($invoice->paid_at ?? $invoice->issue_date)->format("Y-m-d"),
                        "Payment received for " . $invoice->number, $invoice->currency, 0, $rest, [
                            "invoice_id" => $invoice->id,
                            "invoice_number" => $invoice->number,
                        ]);
                }
            }
            elseif ($invoice->displayStatus() === "overdue")
            {
                $overdue[$invoice->currency] = ($overdue[$invoice->currency] ?? 0) + max(0, $invoice->total_cents - $paid);
            }
        }

        if ($advanced)
        {
            $rows = array_merge($rows, $advanced::entries($client_id));
        }

        return static::assemble($rows, $overdue);
    }

    // one line of the ledger. $extra can set: invoice_id, invoice_number, entry_id, method, note
    public static function row(string $type, string $date, string $description, string $currency, int $debit_cents, int $credit_cents, array $extra = []): array
    {
        return [
            "type" => $type,
            "date" => $date,
            "description" => $description,
            "currency" => $currency,
            "debit_cents" => $debit_cents,
            "credit_cents" => $credit_cents,
            "invoice_id" => $extra["invoice_id"] ?? null,
            "invoice_number" => $extra["invoice_number"] ?? null,
            "entry_id" => $extra["entry_id"] ?? null,
            "method" => $extra["method"] ?? null,
            "note" => $extra["note"] ?? null,
        ];
    }

    // Puts the lines in order (by date, invoices before payments on the same day),
    // splits them per currency and adds the running balance. No database in here.
    public static function assemble(array $rows, array $overdue_by_currency = []): array
    {
        // usort keeps the order of lines that are equal (PHP 8)
        usort($rows, fn ($a, $b) => [$a["date"], static::ORDER[$a["type"]]] <=> [$b["date"], static::ORDER[$b["type"]]]);

        $ledgers = [];

        foreach ($rows as $row)
        {
            $currency = $row["currency"];

            $ledgers[$currency] ??= [
                "currency" => $currency,
                "entries" => [],
                "debit_cents" => 0,
                "credit_cents" => 0,
                "balance_cents" => 0,
                "overdue_cents" => (int) ($overdue_by_currency[$currency] ?? 0),
            ];

            $ledgers[$currency]["debit_cents"] += $row["debit_cents"];
            $ledgers[$currency]["credit_cents"] += $row["credit_cents"];
            $ledgers[$currency]["balance_cents"] += $row["debit_cents"] - $row["credit_cents"];

            $row["balance_cents"] = $ledgers[$currency]["balance_cents"];
            $ledgers[$currency]["entries"][] = $row;
        }

        ksort($ledgers);

        return array_values($ledgers);
    }
}