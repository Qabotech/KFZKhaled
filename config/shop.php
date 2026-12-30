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

    // "Jetzt bei Google bewerten" button in the thank-you mail (admin → Erledigt).
    // Listing link from the Maps embed; a direct g.page/r/…/review link from
    // Google Business Profile can be set via SHOP_GOOGLE_REVIEW_URL.
    'google_review_url' => env('SHOP_GOOGLE_REVIEW_URL', 'https://www.google.com/maps?cid=9482941280537664894'),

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
        // Online bookings need a photo/PDF of the Fahrzeugschein (step 4).
        'registration_required' => (bool) env('SHOP_BOOKING_REGISTRATION_REQUIRED', true),
        // Grid for start times and booked blocks: 120 = appointments every two
        // hours (11:00, 13:00, …); each booking is rounded up to whole blocks.
        'slot_step_minutes' => (int) env('SHOP_BOOKING_SLOT_STEP_MINUTES', 120),
        'min_lead_minutes' => 120,
        // Default until times are set in /admin/terminzeiten: online appointments
        // within the opening hours, starting at this time (HH:MM). Empty: no limit.
        'earliest_time' => env('SHOP_BOOKING_EARLIEST_TIME', '11:00'),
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
