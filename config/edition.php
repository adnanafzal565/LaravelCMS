<?php

return [
    // "free" or "premium". One switch for the whole app and all modules.
    "mode" => env("APP_EDITION", "free"),

    // Shown in the footer of the Project Manager theme. In the free edition the footer also
    // invites people to contact the developer to buy the premium version. The contact email
    // and WhatsApp number come from the site settings ("email" and "whatsapp").
    "developer" => [
        "name" => "Adnan Afzal",
        "website" => "https://adnan-tech.com",
    ],
];
