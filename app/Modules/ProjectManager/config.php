<?php

use App\Modules\ProjectManager\Premium\Controllers as P;

return [
    // Files attached to chat messages. They are saved on the "private" disk
    // (storage/app/private) and can only be downloaded through the API.
    "attachments" => [
        "disk" => "private",
        "max_files" => 5,
        "max_size_kb" => 10240,
        "mimes" => ["jpg", "jpeg", "png", "gif", "webp", "pdf", "doc", "docx", "xls", "xlsx", "ppt", "pptx", "txt", "csv", "zip"],
    ],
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
