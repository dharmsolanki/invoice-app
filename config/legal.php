<?php

return [
    // Kaun ye service chalata hai: company ya apna poora naam. Deploy se pehle .env me bharo.
    'name' => env('LEGAL_NAME', 'The operator of this service'),

    // Privacy aur Terms ke sawalon ke liye email.
    'contact_email' => env('LEGAL_CONTACT_EMAIL', 'support@example.com'),

    // Shehar jahan ke courts ka zikr Terms me aata hai. Galat ho to .env me badlo.
    'city' => env('LEGAL_CITY', 'Ahmedabad'),

    // Grievance officer ka naam (privacy complaint ke liye). Khali ho to operator hi.
    'grievance_officer' => env('LEGAL_GRIEVANCE_OFFICER', ''),

    // Delete ke baad backup me data kitne din rehta hai. Apne asli backup plan se milao.
    'backup_days' => 30,

    // Dono pages ki "last updated" date.
    'updated' => '11 December 2026',
];