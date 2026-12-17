<?php

return [
    'timezone' => env('APP_TIMEZONE', 'Asia/Karachi'),

    'admin' => [
        'initial_email' => env('ADMIN_INITIAL_EMAIL'),
        'initial_password' => env('ADMIN_INITIAL_PASSWORD'),
    ],

    'contact' => [
        'whatsapp_number' => env('ADMIN_WHATSAPP_NUMBER'),
        'email' => env('ADMIN_CONTACT_EMAIL'),
    ],

    'cnic_hash_key' => env('CNIC_HASH_KEY'),

    // Optional warning threshold percentage (null = disabled; no invented default per RULES.md §8.4)
    'quota_warning_threshold_percent' => null,

    // Predefined PKR salary bands (Rs. 10,000 increments; RULES.md §9)
    'salary_bands' => [
        ['key' => '30000_40000', 'label' => 'Rs. 30,000 – 40,000', 'min' => 30000, 'max' => 40000],
        ['key' => '40000_50000', 'label' => 'Rs. 40,000 – 50,000', 'min' => 40000, 'max' => 50000],
        ['key' => '50000_60000', 'label' => 'Rs. 50,000 – 60,000', 'min' => 50000, 'max' => 60000],
        ['key' => '60000_70000', 'label' => 'Rs. 60,000 – 70,000', 'min' => 60000, 'max' => 70000],
        ['key' => '70000_80000', 'label' => 'Rs. 70,000 – 80,000', 'min' => 70000, 'max' => 80000],
        ['key' => '80000_90000', 'label' => 'Rs. 80,000 – 90,000', 'min' => 80000, 'max' => 90000],
        ['key' => '90000_100000', 'label' => 'Rs. 90,000 – 100,000', 'min' => 90000, 'max' => 100000],
        ['key' => '100000_110000', 'label' => 'Rs. 100,000 – 110,000', 'min' => 100000, 'max' => 110000],
        ['key' => '110000_120000', 'label' => 'Rs. 110,000 – 120,000', 'min' => 110000, 'max' => 120000],
        ['key' => '120000_130000', 'label' => 'Rs. 120,000 – 130,000', 'min' => 120000, 'max' => 130000],
        ['key' => '130000_140000', 'label' => 'Rs. 130,000 – 140,000', 'min' => 130000, 'max' => 140000],
        ['key' => '140000_150000', 'label' => 'Rs. 140,000 – 150,000', 'min' => 140000, 'max' => 150000],
        ['key' => '150000_160000', 'label' => 'Rs. 150,000 – 160,000', 'min' => 150000, 'max' => 160000],
        ['key' => '160000_170000', 'label' => 'Rs. 160,000 – 170,000', 'min' => 160000, 'max' => 170000],
        ['key' => '170000_180000', 'label' => 'Rs. 170,000 – 180,000', 'min' => 170000, 'max' => 180000],
        ['key' => '180000_190000', 'label' => 'Rs. 180,000 – 190,000', 'min' => 180000, 'max' => 190000],
        ['key' => '190000_200000', 'label' => 'Rs. 190,000 – 200,000', 'min' => 190000, 'max' => 200000],
    ],

    'profile_photo' => [
        'max_kb' => 2048,
        'allowed_mimes' => ['image/jpeg', 'image/png'],
        'allowed_extensions' => ['jpg', 'jpeg', 'png'],
        'disk' => 'local',
        'directory' => 'profile-photos',
    ],
];
