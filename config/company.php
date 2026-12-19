<?php

return [
    'short_en' => env('COMPANY_SHORT_EN', 'DEMO'),
    'short_ar' => env('COMPANY_SHORT_AR', 'DEMO'),
    'name_en' => env('COMPANY_NAME_EN', 'DEMO Construction & Trading Co.'),
    'name_ar' => env('COMPANY_NAME_AR', 'شركة DEMO للمقاولات والتجارة'),
    'city_en' => 'Jeddah, Saudi Arabia',
    'city_ar' => 'جدة، المملكة العربية السعودية',
    'address_en' => env('COMPANY_ADDRESS_EN', 'King Abdulaziz Road, Al-Rawdah District, Jeddah 23434'),
    'address_ar' => env('COMPANY_ADDRESS_AR', 'طريق الملك عبدالعزيز، حي الروضة، جدة 23434'),
    'phone' => env('COMPANY_PHONE', '+966 12 664 8920'),
    'whatsapp' => env('COMPANY_WHATSAPP', '966558420190'),
    'email' => env('COMPANY_EMAIL', 'projects@demo-jeddah.sa'),
    'vat_number' => env('COMPANY_VAT_NUMBER', '310123456700003'),
    'cr_number' => env('COMPANY_CR_NUMBER', '4030482910'),
    'currency' => 'SAR',
    'vat_rate' => 15.0,
    'demo_mode' => (bool) env('APP_DEMO_MODE', true),
];
