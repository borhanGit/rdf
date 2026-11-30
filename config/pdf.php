<?php

return [
    'mode' => 'utf-8',
    'format' => 'A4',
    'author' => '',
    'subject' => '',
    'keywords' => '',
    'creator' => 'Laravel Pdf',
    'display_mode' => 'fullpage',
    'tempDir' => storage_path('app/mpdf/tmp'),
    'pdf_a' => false,
    'pdf_a_auto' => false,
    'icc_profile_path' => '',
    'font_path' => storage_path('fonts/'),
    'font_data' => [
        'lohit_bengali' => [
            'R' => 'Lohit-Bengali.ttf',
            'useOTL' => 0xFF,
        ],
        'noto_bengali' => [
            'R' => 'NotoSansBengali-Regular.ttf',
            'B' => 'NotoSansBengali-Bold.ttf',
            'useOTL' => 0xFF,
        ],
    ],
];
