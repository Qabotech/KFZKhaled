@php
    use App\Enums\AppointmentStatus;
    $cancelled = $appointment->status === AppointmentStatus::Cancelled;
    $pending = $appointment->status === AppointmentStatus::Pending;
    $money = fn ($v) => number_format((float) $v, 2, ',', '.').' €';
@endphp
<!DOCTYPE html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>{{ $pending ? 'Terminanfrage' : 'Terminbestätigung' }} {{ $appointment->reference }}</title>
<style>
    @page { margin: 18mm 18mm 20mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 10.5pt; color: #1f2328; line-height: 1.45; }
    .header { border-bottom: 3px solid #c09e61; padding-bottom: 8px; margin-bottom: 18px; }
    .shop { font-size: 15pt; font-weight: bold; }
    .shop-meta { color: #57606a; font-size: 9pt; }
    h1 { font-size: 17pt; margin: 0 0 4px; }
    .status { display: inline-block; padding: 2px 8px; border: 1px solid #57606a; border-radius: 10px; font-size: 9pt; }
    .stamp { margin: 10px 0; padding: 8px; border: 2px solid #c8102e; color: #c8102e; font-weight: bold; text-align: center; font-size: 13pt; letter-spacing: 2px; }
    .when { margin: 14px 0; padding: 10px 12px; background: #f3f4f6; border-left: 4px solid #c09e61; }
    .when-date { font-size: 13pt; font-weight: bold; }
    table { width: 100%; border-collapse: collapse; margin: 6px 0 14px; }
    th { text-align: left; font-size: 9pt; color: #57606a; font-weight: normal; padding: 4px 6px 4px 0; width: 32%; vertical-align: top; }
    td { padding: 4px 0; vertical-align: top; }
    .services td, .services th { border-bottom: 1px solid #d0d7de; padding: 5px 6px 5px 0; }
    .services th { width: auto; }
    .num { text-align: right; white-space: nowrap; }
    h2 { font-size: 11pt; margin: 16px 0 4px; }
    .muted { color: #57606a; font-size: 9pt; }
    .link { word-break: break-all; font-size: 9pt; }
    .is-cancelled { text-decoration: line-through; }
    .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 8pt; color: #57606a; border-top: 1px solid #d0d7de; padding-top: 4px; }
</style>
</head>
<body>
    <div class="footer">
        {{ $shop['name'] }} · {{ $shop['address']['street'] }} · {{ $shop['address']['zip_city'] }} · Tel. {{ $shop['phone'] }} · {{ $shop['email'] }}
        — Erstellt am {{ $createdAt->isoFormat('D. MMMM YYYY, HH:mm') }} Uhr
    </div>

    <div class="header">
        <div class="shop">{{ $shop['name'] }}</div>
        <div class="shop-meta">{{ $shop['address']['street'] }}, {{ $shop['address']['zip_city'] }} · Telefon {{ $shop['phone'] }} · {{ $shop['email'] }}</div>
    </div>

    <h1>{{ $pending ? 'Terminanfrage' : 'Terminbestätigung' }}</h1>
    <span class="status">Status: {{ $appointment->status->label() }}</span>

    @if ($cancelled)
        <div class="stamp">STORNIERT</div>
    @endif

    <div class="when">
        <div class="when-date {{ $cancelled ? 'is-cancelled' : '' }}">{{ $start->isoFormat('dddd, D. MMMM YYYY') }}</div>
        <div class="{{ $cancelled ? 'is-cancelled' : '' }}">{{ $start->format('H:i') }} – {{ $end->format('H:i') }} Uhr</div>
        <div class="muted">Buchungsnummer: <strong>{{ $appointment->reference }}</strong></div>
    </div>

    <h2>Leistungen</h2>
    <table class="services">
        <tr><th>Leistung</th><th class="num">Dauer</th><th class="num">Preis</th></tr>
        @foreach ($appointment->services as $service)
            <tr>
                <td>{{ $service->name }}</td>
                <td class="num">ca. {{ $service->pivot->duration_minutes }} Min.</td>
                <td class="num">{{ $service->pivot->price_from !== null ? 'ab '.$money($service->pivot->price_from) : 'nach Aufwand' }}</td>
            </tr>
        @endforeach
    </table>

    <h2>Fahrzeug</h2>
    <table>
        <tr><th>Kennzeichen</th><td>{{ $appointment->vehicle_plate }}</td></tr>
        <tr><th>Fahrzeug</th><td>{{ trim($appointment->vehicle_make.' '.$appointment->vehicle_model) }}</td></tr>
        @if ($appointment->vehicle_mileage !== null)
            <tr><th>Kilometerstand</th><td>{{ $appointment->mileageLabel() }}</td></tr>
        @endif
    </table>

    <h2>Ihre Angaben</h2>
    <table>
        <tr><th>Name</th><td>{{ $appointment->customer_name }}</td></tr>
        <tr><th>E-Mail</th><td>{{ $appointment->email }}</td></tr>
        <tr><th>Telefon</th><td>{{ $appointment->phone }}</td></tr>
        @if ($appointment->notes)
            <tr><th>Anmerkungen</th><td>{{ $appointment->notes }}</td></tr>
        @endif
    </table>

    @if ($cancelUrl)
        <h2>Termin stornieren</h2>
        <p class="muted">Falls Sie den Termin nicht wahrnehmen können, stornieren Sie ihn bitte rechtzeitig online:</p>
        <p class="link"><a href="{{ $cancelUrl }}">{{ $cancelUrl }}</a></p>
    @elseif (! $cancelled)
        <p class="muted">Änderungen oder Absagen bitte telefonisch: {{ $shop['phone'] }}</p>
    @endif

    @if ($pending)
        <p class="muted">Ihre Anfrage ist noch nicht bestätigt. Wir melden uns in Kürze bei Ihnen.</p>
    @endif
</body>
</html>
