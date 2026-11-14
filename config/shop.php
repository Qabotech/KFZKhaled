<?php

/*
|--------------------------------------------------------------------------
| Shop (single location)
|--------------------------------------------------------------------------
|
| Single source of truth for the branch details used by the appointment
| booking flow (wizard, slot engine, e-mails, .ics). Never hardcode these
| values in controllers or Vue components; the frontend receives them from
| GET /api/appointments/bootstrap.
|
*/

return [
    'name' => 'Kfz Meisterbetrieb Khaled',

    'address' => [
        'street' => 'Landstraße 54',
        'zip_city' => '37284 Waldkappel',
        'country' => 'Deutschland',
    ],

    'phone' => '0176 23393002',
    'email' => 'info@kfzmeisterkhaled.de',

    // Receives the "new booking" / "booking cancelled" notifications.
    'notification_email' => env('SHOP_NOTIFICATION_EMAIL', 'info@kfzmeisterkhaled.de'),

    // All wall-clock logic runs in this timezone; timestamps are stored in UTC.
    'timezone' => 'Europe/Berlin',

    // ISO weekday (1 = Monday … 7 = Sunday) => list of [open, close] (HH:MM).
    // An appointment must fit completely inside one interval.
    'opening_hours' => [
        1 => [['09:00', '19:00']],
        2 => [['09:00', '19:00']],
        3 => [['09:00', '19:00']],
        4 => [['09:00', '19:00']],
        5 => [['09:00', '12:30'], ['15:00', '19:00']],
        6 => [['10:00', '19:00']],
        7 => [],
    ],

    'booking' => [
        'slot_step_minutes' => 30,
        'min_lead_minutes' => 120,
        'horizon_days' => 60,
        // Number of appointments that may overlap (workshop capacity).
        'capacity' => 1,
        // true: new bookings are "confirmed"; false: "pending" until the admin confirms.
        'auto_confirm' => true,
        // DSGVO: cancelled/completed appointments are deleted after this many months.
        'retention_months' => 12,
    ],

    // Optional Cloudflare Turnstile (third party, therefore off by default).
    // Keys: config/services.php → turnstile.
    'turnstile' => [
        'enabled' => (bool) env('TURNSTILE_ENABLED', false),
    ],
];
