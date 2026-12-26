<?php

return [

    'otp' => [
        'length' => (int) env('OTP_LENGTH', 6),
        'expiry_minutes' => (int) env('OTP_EXPIRY_MINUTES', 10),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => 60,
    ],

    'login' => [
        'max_attempts' => (int) env('LOGIN_MAX_ATTEMPTS', 5),
        'lock_minutes' => (int) env('LOGIN_LOCK_MINUTES', 15),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'api_url' => env('SMS_API_URL'),
        'api_key' => env('SMS_API_KEY'),
        'sender_id' => env('SMS_SENDER_ID'),
    ],

    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
    ],

    'codes' => [
        'property_prefix' => 'RE-',
        'enquiry_prefix' => 'ENQ-',
        'site_visit_prefix' => 'SV-',
        'employee_prefix' => 'EMP-',
    ],

    'uploads' => [
        'image_max_kb' => 5120,
        'video_max_kb' => 51200,
        'document_max_kb' => 10240,
        'image_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'video_mimes' => ['mp4', 'mov', 'webm'],
        'document_mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
        'max_gallery_images' => 20,
    ],

    'pagination' => [
        'default' => 15,
        'max' => 100,
    ],
];
