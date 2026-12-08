<?php

return [
    'trial_reminders' => env('SALON_TRIAL_REMINDERS', false),
    'alert_email' => env('SALON_ALERT_EMAIL'),
    'alert_summary' => env('SALON_ALERT_SUMMARY', false),
    'support_email' => env('SALON_SUPPORT_EMAIL'),
    'support_phone' => env('SALON_SUPPORT_PHONE'),
    'trial_requests' => env('SALON_TRIAL_REQUESTS', false),
    'version' => '1.8.0',
    'subdomain_placeholder_sha256' => env('SALON_SUBDOMAIN_PLACEHOLDER_SHA256'),
    'subdomain_root' => env('SALON_SUBDOMAIN_ROOT'),
    'backup_directory' => storage_path('app/private/backups'),
    'backup_retention_days' => 30,
    'admin_password' => env('SALON_ADMIN_PASSWORD'),
    'demo_hub' => env('SALON_DEMO_HUB', false),
    'demo_viewer_enabled' => env('SALON_DEMO_VIEWER_ENABLED', false),
    'demo_viewer_email' => env('SALON_DEMO_VIEWER_EMAIL', 'demo@example.test'),
    'demo_urls' => [
        'salon' => env('SALON_DEMO_SALON_URL'),
        'barber' => env('SALON_DEMO_BARBER_URL'),
        'nails' => env('SALON_DEMO_NAILS_URL'),
    ],
    'contact_url' => env('SZALON_CONTACT_URL', 'https://szoftlab.hu'),
];
