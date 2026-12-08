<?php

use App\Modules\ProjectManager\Premium\Controllers as P;

return [
    // Shown as locked in free, real in premium.
    // "controller" is how has_premium() confirms the premium code exists.
    "premium_features" => [
        "invoices" => [
            "name" => "Invoices",
            "description" => "Create and send invoices to your clients.",
            "controller" => P\InvoiceController::class,
        ],
        "ledger" => [
            "name" => "Client Ledger",
            "description" => "A full financial ledger for each client.",
            "controller" => P\LedgerController::class,
        ],
        "payment-links" => [
            "name" => "Payment Links",
            "description" => "Let clients pay invoices online via Stripe.",
            "controller" => P\PaymentController::class,
        ],
        "time-tracking" => [
            "name" => "Time Tracking",
            "description" => "Track time spent on every task.",
            "controller" => P\TimeController::class,
        ],
    ],
];
