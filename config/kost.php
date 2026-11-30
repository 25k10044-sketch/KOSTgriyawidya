<?php

return [
    'whatsapp_number' => env('WARDEN_WHATSAPP_NUMBER'),
    'payment_bank' => env('KOST_PAYMENT_BANK'),
    'payment_account_number' => env('KOST_PAYMENT_ACCOUNT_NUMBER'),
    'payment_account_holder' => env('KOST_PAYMENT_ACCOUNT_HOLDER'),
    'address' => env('KOST_ADDRESS'),
    'map_latitude' => env('KOST_MAP_LATITUDE'),
    'map_longitude' => env('KOST_MAP_LONGITUDE'),
    'initial_vacancies' => (int) env('KOST_INITIAL_VACANCIES', 8),
    'initial_active_tenants' => (int) env('KOST_INITIAL_ACTIVE_TENANTS', 25),
];
