# Plan: Online-Terminbuchung ("Termin vereinbaren") for KFZ Khaled

## Context
Today the "Termin buchen" button opens WhatsApp (`resources/js/data/business.ts` → `whatsapp.booking`). The shop wants a self-service booking flow like ATU's, but for one location: pick services, enter the vehicle, pick a slot, enter contact details, confirm, then receive an e-mail with an .ics file and a cancellation link. The shop gets a notification and a small admin area.

### What exists (findings)
- **Architecture: API + standalone Vue SPA. There is no Inertia.** `routes/web.php` → `SpaController@show` renders the `resources/views/app.blade.php` shell with SEO meta from `resources/js/data/seo.json` (via `config/seo.php`). The client side uses `vue-router` (`resources/js/router.ts`). There is no Pinia and no `routes/api.php`.
- **No database schema at all.** `database/migrations/` does not exist. `User` model and `UserFactory` exist, but there's no users table. phpunit.xml has the sqlite `:memory:` lines commented out.
- **No auth.** `bootstrap/app.php` deliberately removes `StartSession`, `ShareErrorsFromSession` and `ValidateCsrfToken` from the `web` group so the site sets no cookies before consent (DSGVO).
- **Business data** lives in `resources/js/data/business.ts`. Opening hours: Mo–Do 09:00–19:00, Fr 09:00–12:30 + 15:00–19:00, Sa 10:00–19:00, So closed.
- **Services** on the home page (`HomePage.vue` lines 12–21): Kfz-Reparaturen, Elektronische Fahrzeugdiagnose, Reifenservice & Reifenwechsel, Inspektion, Klimaservice, Motoreninstandsetzung, TÜV/HU & AU, plus Bremsenservice, Ölwechsel, Auspuffarbeiten, Fahrwerkswartung.
- **CSS:** `resources/css/app.css` imports the legacy `style.css` + `tokens.css` (gold/neutral tokens) + component CSS. No Tailwind.
- **Tooling:** `npm run lint`, `npm run typecheck`, `npm run lint:php` (Pint), `php artisan test`.

### Decisions confirmed by user
1. **Migrations:** create *new* migration files (none exist). Never edit an existing one.
2. **Admin auth:** minimal session login with the `User` model + users migration + `admin:create` artisan command. Sessions and CSRF are turned on **only** for `/admin/*`, so public pages still set no cookies.
3. **Services:** seed the 11 services above with **TODO placeholder** durations and prices. The user will send the real values, which can also be edited in the admin area.
4. **Home CTA:** the "Termin buchen" button switches from WhatsApp to a router link to `/termin` (last step).

### Defaults I chose (say so if you disagree)
- **No new npm/composer dependencies.** No Pinia: state is one module-level `reactive()` object in a composable. Calendar: a custom month grid built on `Date` + `Intl` (no date library). The .ics file is a hand-built string.
- **Timestamps** are stored in UTC. All wall-clock logic uses `CarbonImmutable` in `config('shop.timezone') = 'Europe/Berlin'`. `APP_TIMEZONE` stays UTC.
- **New bookings are `confirmed`** when `shop.booking.auto_confirm = true`, which is the default and matches ATU. Set it to `false` to create `pending` bookings that the admin confirms.
- **Capacity** = 1 parallel appointment (`shop.booking.capacity`), configurable.
- **Lead time** is 2 h (`min_lead_minutes`) and the **horizon** is 60 days. The **slot grid** uses 30-minute steps.
- **Wizard step is mirrored in the URL** (`/termin?schritt=3`) so the browser back button moves one step back. Users can't skip ahead to steps they haven't finished.
- **Wizard data stays in memory only** (no localStorage). A reload restarts the wizard.
- **Turnstile:** the hook exists but is **off by default**. Cloudflare is a third party, which conflicts with "no third-party services on this flow" unless you enable it consciously.

---

## DB schema (new migrations)
| table | columns |
|---|---|
| `users` | Laravel default (id, name, email unique, password, remember_token, timestamps) |
| `sessions` | only if SESSION_DRIVER=database. **Not needed**: .env.example uses `file` |
| `services` | id, name string(120), description text null, duration_minutes unsignedSmallInt, price_from decimal(8,2) null, active bool default true, sort_order unsignedSmallInt default 0, timestamps |
| `appointments` | id, customer_name string(120), email string(190), phone string(40), vehicle_plate string(12) (normalized "ESW-AB 123"), vehicle_make string(60), vehicle_model string(60) null, notes text null, starts_at datetime (UTC), ends_at datetime (UTC), status string(16) default 'pending' (enum backed by `App\Enums\AppointmentStatus`: pending/confirmed/cancelled/completed), cancellation_token uuid unique, ip_hash char(64) null, cancelled_at datetime null, timestamps. Indexes: (starts_at, ends_at), status |
| `appointment_service` | appointment_id FK cascadeOnDelete, service_id FK restrictOnDelete, duration_minutes snapshot, price_from snapshot, PK(appointment_id, service_id) |
| `blocked_slots` | id, date date, start_time time null, end_time time null (both null = whole day), reason string(190) null, timestamps. Index date |

Notes: I use a string column + PHP enum instead of a DB `enum` (portable across sqlite and MySQL). The pivot keeps duration/price **snapshots** so later price edits don't rewrite history. `ip_hash = hash_hmac('sha256', ip, app.key)`, so no raw IP is stored.

## config/shop.php (the only source for branch data used by the booking flow)
```php
return [
  'name' => 'Kfz Meisterbetrieb Khaled',
  'address' => ['street' => 'Landstraße 54', 'zip_city' => '37284 Waldkappel', 'country' => 'Deutschland'],
  'phone' => '0176 23393002',
  'email' => 'info@kfzmeisterkhaled.de',
  'notification_email' => env('SHOP_NOTIFICATION_EMAIL', 'info@kfzmeisterkhaled.de'),
  'timezone' => 'Europe/Berlin',
  'opening_hours' => [ // ISO weekday => list of [open, close]
    1 => [['09:00','19:00']], 2 => [['09:00','19:00']], 3 => [['09:00','19:00']], 4 => [['09:00','19:00']],
    5 => [['09:00','12:30'], ['15:00','19:00']], 6 => [['10:00','19:00']], 7 => [],
  ],
  'booking' => ['slot_step_minutes' => 30, 'min_lead_minutes' => 120, 'horizon_days' => 60,
                'capacity' => 1, 'auto_confirm' => true, 'retention_months' => 12],
  'turnstile' => ['enabled' => env('TURNSTILE_ENABLED', false)], // keys in config/services.php
];
```
Vue receives the shop data from `GET /api/appointments/bootstrap`. Nothing is hardcoded in components or controllers. (`business.ts` stays for the existing pages. Unifying it with this config is a possible follow-up and out of scope.)

## Route table
| Method | URI | Name | Handler | Middleware |
|---|---|---|---|---|
| GET | /termin | appointments.wizard | SpaController@show (page `termin`) | web |
| GET | /termin/{token}/stornieren | appointments.cancel.show | SpaController@show (page `terminStornieren`, noindex) | web |
| POST | /termin/{token}/stornieren | appointments.cancel | Appointments\CancelAppointmentController | web, throttle:10,1 |
| GET | /api/appointments/bootstrap | appointments.bootstrap | Appointments\BookingApiController@bootstrap (services + shop + booking limits) | api |
| GET | /api/appointments/days?month=YYYY-MM&services[]= | appointments.days | …@days (per-date bookable flag for the calendar) | api, throttle:60,1 |
| GET | /api/appointments/slots?date=YYYY-MM-DD&services[]= | appointments.slots | …@slots | api, throttle:60,1 |
| POST | /api/appointments | appointments.store | …@store (StoreAppointmentRequest) | api, throttle:5,1 |
| GET | /api/appointments/by-token/{token} | appointments.lookup | …@lookup (minimal recap for the cancel page) | api, throttle:10,1 |
| GET/POST | /admin/login, /admin/logout | admin.login, admin.logout | Admin\AuthController | admin group |
| GET | /admin/termine | admin.appointments.index | Admin\AppointmentController@index (filter by date/status) | admin + auth |
| POST | /admin/termine/{appointment}/status | admin.appointments.status | …@updateStatus | admin + auth |
| GET/POST/DELETE | /admin/sperrzeiten[/{blockedSlot}] | admin.blocked-slots.* | Admin\BlockedSlotController | admin + auth |
| GET/POST/PUT | /admin/leistungen[/{service}] | admin.services.* | Admin\ServiceController (activate/deactivate, no hard delete) | admin + auth |

Routing wiring in `bootstrap/app.php`:
- `withRouting(api: routes/api.php)` registers the API routes without Sanctum (no `install:api`).
- `then:` registers `routes/admin.php` with a new `admin` middleware group: EncryptCookies, AddQueuedCookies, StartSession, ShareErrorsFromSession, ValidateCsrfToken, SubstituteBindings.
- The public `web` group stays cookie-free. Cancel POST is protected by the unguessable UUID token plus throttle, because the public group has no CSRF. It only changes state the token holder owns.

## Slot engine (`App\Services\Appointments\SlotEngine`)
```
slotsFor(date, serviceIds):
  tz      = config shop.timezone
  step    = booking.slot_step_minutes
  dur     = ceil(sum(active services.duration_minutes) / step) * step      # min = step
  day     = CarbonImmutable::createFromFormat('Y-m-d', date, tz)->startOfDay()
  now     = CarbonImmutable::now(tz)
  if day < now.startOfDay or day > now + horizon_days: return []
  intervals = opening_hours[day.isoWeekday]                              # may be []
  busy  = appointments(status in [pending, confirmed])
            overlapping [day.startOfDay, day.endOfDay] (converted to UTC)  -> [start,end]
        + blocked_slots(date = day): whole day -> [00:00, 24:00] else [start_time, end_time]
  result = []
  for [open, close] in intervals:
     o = day.setTimeFromTimeString(open)     # wall-clock in tz → DST-safe
     c = day.setTimeFromTimeString(close)
     t = o
     while t + dur <= c:                     # must fit inside ONE opening interval (no Friday lunch-break spanning)
        end = t + dur
        overlaps = count(b in busy where b.start < end and b.end > t)
        result.push({ time: t.format('H:i'), available: t >= now + min_lead && overlaps < capacity })
        t = t + step
  return result

daysFor(month, serviceIds): for each date in month → { date, bookable: any(slotsFor(date).available) }
  (one query for the month's appointments/blocks, then evaluated in memory)

isBookable(startsAt, serviceIds): slot exists in slotsFor(date) with time == startsAt and available
```
**Booking race:** `store` runs inside `DB::transaction`. It re-queries overlapping appointments with `lockForUpdate()` (on MySQL; sqlite serializes writes anyway), re-checks `isBookable`, and only then inserts. If the check fails the response is 409 "Dieser Termin ist leider nicht mehr verfügbar." and the frontend reloads the slots.

**DST:** slots are built from the date + "H:i" in Europe/Berlin and never as "midnight + N minutes", then stored as UTC. Tests cover the Saturday before and the Monday after both 2027 switch dates.

## Validation (German messages, mirrored client-side)
- `services`: required array, min 1, each `exists:services,id` where active.
- `vehicle_plate`: required. The `App\Rules\GermanLicensePlate` rule uppercases the value, normalizes the separators, and matches `^[A-ZÄÖÜ]{1,3}[- ]?[A-Z]{1,2}[- ]?[1-9]\d{0,3}[EH]?$` with ≤ 8 significant characters. → "Bitte geben Sie ein gültiges deutsches Kennzeichen ein (z. B. ESW-AB 123)."
- `vehicle_make` required max 60, `vehicle_model` nullable max 60.
- `starts_at`: required `Y-m-d\TH:i` in the shop timezone, plus a SlotEngine check.
- `customer_name` required max 120, `email` required `email:rfc` max 190, `phone` required `^[+0-9 ()\/-]{6,40}$`, `notes` nullable max 1000.
- `privacy` accepted → "Bitte stimmen Sie der Datenschutzerklärung zu."
- Honeypot `website`: must be empty. If it's filled, the API returns a fake 201 without saving anything. Optional `cf-turnstile-response` is only checked when Turnstile is enabled.
- Messages live in `StoreAppointmentRequest::messages()`/`attributes()`. The app has no `lang/` dir, so this avoids publishing lang files. Client rules live in `resources/js/booking/validation.ts` with the same regexes and texts. A test pins the plate regex on both sides with the same sample list.

## E-mails
- `AppointmentBookedMail` (to customer): Markdown mail in German with recap, shop address and phone (from config), cancellation link `route('appointments.cancel.show', token)`, and a `.ics` attachment from `App\Support\IcsCalendar` (VEVENT, UTC times, UID = token@host, LOCATION from config).
- `AppointmentNotificationMail` (to `shop.notification_email`): all booking data, with reply-to set to the customer.
- `AppointmentCancelledMail` to the shop when a customer cancels (small, but useful).
- Mails are sent via `Mail::to()->queue()` after commit. `QUEUE_CONNECTION=sync` today, so they go out immediately.

## Retention (DSGVO)
`Appointment` uses `MassPrunable`, with `prunable()` = status in [cancelled, completed] AND ends_at < now − 12 months. It's scheduled in `routes/console.php`: `Schedule::command('model:prune')->daily()`. The pivot cascades. **The server needs a cron entry for `php artisan schedule:run`**, which goes in the deploy notes.
⚠️ Gap: past `confirmed` appointments that nobody marks `completed` would never be pruned. I'll add a daily `appointments:complete-past` step that marks confirmed appointments as completed once `ends_at` is more than 1 day ago.

## Frontend component tree
```
resources/js/
  pages/BookingPage.vue                 (route /termin, meta.page 'termin')
  pages/CancelBookingPage.vue           (route /termin/:token/stornieren)
  booking/
    api.ts            fetch wrappers (bootstrap, days, slots, store, lookup, cancel), typed
    types.ts          Service, Shop, Slot, BookingPayload …
    useBooking.ts     single module-level reactive() state + step guards + reset()
    validation.ts     German messages, plate/phone/email regexes
    plate.ts          normalizePlate()
    components/
      BookingWizard.vue    step header (aria-current), syncs step <-> ?schritt, focus management on step change
      StepServices.vue     checkbox cards: name, duration, "ab X €" (Intl.NumberFormat de-DE)
      StepVehicle.vue      Kennzeichen (live normalize), Marke, Modell (optional)
      StepDateTime.vue
        MonthCalendar.vue  role="grid", arrow-key nav, closed/blocked/past days disabled
        SlotGrid.vue       buttons, disabled = greyed, aria-live="polite" loading/empty text
      StepContact.vue      name, email, phone, notes, DSGVO checkbox → RouterLink /datenschutz (new tab)
      StepSummary.vue      read-only recap + "Termin verbindlich buchen" (honeypot field visually hidden)
      StepConfirmation.vue reference (e.g. KH-2026-000123), date/time, "Termin stornieren" link
  css: resources/css/components/booking.css (imported in app.css; uses tokens.css vars + existing .btn classes, mobile-first)
```

## Existing files touched (dependency map, per CLAUDE.md)
| File | Referenced by / references | Change |
|---|---|---|
| `bootstrap/app.php` | framework entry | add `api:` routing + `then:` admin group. The `web` removals stay unchanged |
| `routes/web.php` | SpaController, RoutesTest | add `/termin`, `/termin/{token}/stornieren` before `fallback` |
| `routes/console.php` | scheduler | add prune and complete-past schedules |
| `resources/js/data/seo.json` | `config/seo.php` → SpaController + `app.blade.php`; `seo.ts` (`PageKey` type) → `router.ts`, `legacyFonts.ts`; RoutesTest | add `termin` and `terminStornieren` (robots noindex) |
| `resources/js/router.ts` | `app.ts` | add 2 routes |
| `resources/js/legacyFonts.ts` | router | check that the new page keys get the correct fonts |
| `resources/css/app.css` | `app.blade.php` @vite | add one `@import` |
| `resources/js/pages/HomePage.vue` | router | Termin button → `/termin` (last step) |
| `database/seeders/DatabaseSeeder.php` | artisan | call ServiceSeeder |
| `phpunit.xml` | tests | enable sqlite `:memory:` |
| `.env.example` | – | `SHOP_NOTIFICATION_EMAIL`, `TURNSTILE_*` |
| `config/services.php` | – | turnstile keys |

Before each edit to these files I'll grep for their imports and references again.

## Implementation checklist (each step ≤ 5 files; commit + `php artisan test`, `npm run lint`, `npm run typecheck`, `npm run lint:php` after each)
0. `APPOINTMENTS_PLAN.md` (copy of this plan).
1. `config/shop.php`, `.env.example`, `phpunit.xml` (sqlite memory), `tests/Unit/ShopConfigTest.php`.
2. Migrations: `services`, `appointments`, `appointment_service`, `blocked_slots`.
3. `app/Enums/AppointmentStatus.php`, models `Service`, `Appointment` (casts, relations, MassPrunable, `reference` accessor), `BlockedSlot`.
4. Factories ×3 + `ServiceSeeder` (11 services, TODO durations/prices). Wire into `DatabaseSeeder` in the same step if it fits; otherwise in step 4b.
5. `SlotEngine` + `tests/Unit/SlotEngineTest.php` (opening hours, Friday break, blocks, overlaps, lead time, horizon, DST).
6. `bootstrap/app.php` (api routing), `routes/api.php`, `BookingApiController` (bootstrap/days/slots), `SlotsRequest`, feature test.
7. `GermanLicensePlate` rule, `StoreAppointmentRequest`, `tests/Unit/GermanLicensePlateTest.php`.
8. `App\Actions\CreateAppointment` (transaction + recheck + snapshots + ip_hash), controller `store`, route, `tests/Feature/CreateAppointmentTest.php` (validation, 409, honeypot, throttle).
9. `IcsCalendar`, `AppointmentBookedMail`, `AppointmentNotificationMail` + 2 Markdown views.
10. Dispatch the mails from CreateAppointment + `AppointmentCancelledMail` + test with `Mail::fake()`.
11. Cancel backend: `routes/web.php`, `CancelAppointmentController`, `lookup` endpoint, `seo.json` entries, `tests/Feature/CancelAppointmentTest.php` (+ RoutesTest cases).
12. Retention: `appointments:complete-past` command, `routes/console.php` schedules, prune test.
13. Frontend base: `booking/types.ts`, `api.ts`, `useBooking.ts`, `validation.ts`, `plate.ts`.
14. `router.ts`, `BookingPage.vue`, `BookingWizard.vue`, `StepServices.vue`, `StepVehicle.vue`.
15. `MonthCalendar.vue`, `SlotGrid.vue`, `StepDateTime.vue`.
16. `StepContact.vue`, `StepSummary.vue`, `StepConfirmation.vue`.
17. `CancelBookingPage.vue`, `booking.css`, `app.css` import, check `legacyFonts.ts`.
18. Admin auth: `users` migration, `bootstrap/app.php` admin group, `routes/admin.php`, `Admin\AuthController`, `admin/login.blade.php`.
19. `admin:create` command, admin layout Blade + `resources/css/admin.css`, auth test.
20. Admin appointments: controller, index view (filter date/status, confirm/cancel/complete), test.
21. Admin blocked slots: controller, views, test.
22. Admin services: controller, views, test.
23. Turnstile hook (off by default): `App\Rules\Turnstile`, `config/services.php`, frontend widget only when enabled.
24. Home CTA → `/termin` (`HomePage.vue`), plus a smoke check of the full flow.

## Open items that need you (not blocking the plan)
- **Durations and "ab"-prices** for the 11 services. These replace the seeder TODOs before go-live.
- **Datenschutz text:** the privacy page needs a section on booking-data processing (purpose, legal basis Art. 6(1)(b), 12-month retention, mail provider). I won't write legal text. Please provide it, and I'll insert it.
- **Production mail transport** (.env MAIL_*): today it's `log`.
- **Cron** for `schedule:run` on the host.
- The site-wide Font Awesome CDN in `app.blade.php` also loads on `/termin`. It's a third-party request, and it already exists today. Out of scope unless you want it self-hosted.

## Verification
- `php artisan migrate:fresh --seed`, then `php artisan admin:create`.
- `php artisan test`: SlotEngine unit tests (incl. DST, Friday break, blocks), create/validation/409/honeypot/throttle, mails (`Mail::fake`, .ics attached, cancel link), cancel flow, prune, admin auth (guest redirected, CSRF on admin only), and RoutesTest for the new pages. Also check that the public pages still send **no Set-Cookie**.
- `npm run lint && npm run typecheck && npm run build`.
- Manual run (`composer dev`) at 375 px and on desktop: book a Friday 12:00 slot with a 60-min service, which must not be offered because it would span the break. Then check that the mail appears in the log with the .ics, cancel it via the link, and confirm the slot is free again. Do the whole flow keyboard-only and check that the browser back button walks back through the steps.

---

## Implementation status (2026-11-14)

All checklist steps are implemented on `feature/appointments`, each in its own commit. Tests, Pint, ESLint, vue-tsc and the Vite build pass. An end-to-end smoke test ran against a local server.

### Deviations from the plan
- **Mails are sent synchronously** (`App\Support\AppointmentMailer`), not queued. On shared hosting without a queue worker, queued mails would never leave. Failures are logged and don't undo the booking.
- **Rate limits use named limiters** (`AppServiceProvider`: `appointments-read` 60/min, `appointments-store` 5/min, `appointments-cancel` 10/min, `admin-login` 5/min). A plain `throttle:N,M` shares one counter per IP across all routes, so browsing the calendar would have used up the 5 booking attempts.
- **Cancel page route:** `GET /termin/{token}/stornieren` goes through `CancelAppointmentController@show`, which delegates to `SpaController`. Route parameters are passed positionally, so `{token}` can't be combined with a `page` default.
- **Booking pages use self-hosted fonts.** `app.blade.php` and `legacyFonts.ts` were not loading Google Fonts only on home. They now skip it on `/termin` too, because the flow must not contact third parties (DSGVO).
- **Past appointments:** `appointments:complete-past` also marks never-confirmed `pending` appointments as `cancelled`, so they are pruned too.
- **The users migration also creates `sessions`**, because `SESSION_DRIVER` defaults to `database` when unset.
- **`DatabaseSeeder` no longer creates a "Test User"**, since that would be a known admin credential.
- Order: cancellation backend came before mail dispatch, because the mails link to the cancel route.

### Go-live checklist (Hostinger)
1. `.env`: DB credentials (MySQL), `APP_URL=https://kfzmeisterkhaled.de`, `MAIL_*` (SMTP), `SHOP_NOTIFICATION_EMAIL`, `SESSION_SECURE_COOKIE=true`.
2. `php artisan migrate --force`, then `php artisan db:seed --class=ServiceSeeder --force`.
3. `php artisan admin:create` asks for the password interactively.
4. Under /admin/leistungen, set the real **durations and "ab" prices** (seeded with placeholders: 60 min, no price).
5. Cron job: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1` (retention and complete-past jobs).
6. Datenschutzerklärung: add a section on booking-data processing (purpose, Art. 6(1)(b) GDPR, 12-month retention, mail provider). The legal text must come from the shop owner.
7. `npm run build` and deploy `public/build`.
8. Optional: Turnstile (`TURNSTILE_ENABLED`, keys). Mention Cloudflare in the privacy policy first.
