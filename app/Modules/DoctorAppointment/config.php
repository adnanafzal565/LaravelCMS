<?php

use App\Modules\DoctorAppointment\Premium\Controllers as P;

return [
    // Shown as locked in free, real in premium. All of them live in the admin panel
    // (/doctor-appointment/admin/{key}); "controller" is how has_premium() confirms the premium code exists.
    "premium_features" => [
        "chat" => [
            "name" => "Chat with Doctor",
            "description" => "Patients can message the doctor, and the doctor answers from the admin panel.",
            "controller" => P\ChatController::class,
        ],
        "reminders" => [
            "name" => "Appointment Reminders",
            "description" => "Automatic email and SMS reminders before every appointment.",
            "controller" => P\ReminderController::class,
        ],
        "billing" => [
            "name" => "Billing & Invoices",
            "description" => "Fees, invoices and payments for every visit.",
            "controller" => P\BillingController::class,
        ],
        "lab-tests" => [
            "name" => "Laboratory Tests",
            "description" => "Order lab tests, track samples and attach results to the patient's record.",
            "controller" => P\LabTestController::class,
        ],
        "patient-portal" => [
            "name" => "Patient Portal",
            "description" => "Patients log in to see their appointment history, prescriptions, records, bills and lab results.",
            "controller" => P\PortalController::class,
        ],
    ],
];