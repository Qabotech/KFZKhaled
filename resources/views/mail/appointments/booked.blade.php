<x-mail::message>
# Guten Tag {{ $appointment->customer_name }},

@if ($pending)
vielen Dank für Ihre Terminanfrage. Wir prüfen sie und melden uns in Kürze bei Ihnen.
@else
vielen Dank für Ihre Buchung. Ihr Termin ist bestätigt.
@endif

<x-mail::panel>
**{{ $start->isoFormat('dddd, D. MMMM YYYY') }}**<br>
{{ $start->format('H:i') }} – {{ $end->format('H:i') }} Uhr
</x-mail::panel>

<x-mail::table>
| | |
|:--|:--|
| Buchungsnummer | {{ $appointment->reference }} |
| Leistungen | {{ $appointment->services->pluck('name')->join(', ') }} |
| Fahrzeug | {{ $appointment->vehicle_plate }} · {{ trim($appointment->vehicle_make.' '.$appointment->vehicle_model) }} |
@if ($appointment->vehicle_mileage !== null)
| Kilometerstand | {{ $appointment->mileageLabel() }} |
@endif
</x-mail::table>

**So finden Sie uns:**<br>
{{ $shop['name'] }}<br>
{{ $shop['address']['street'] }}, {{ $shop['address']['zip_city'] }}<br>
Telefon: {{ $shop['phone'] }}

Den Termin finden Sie auch im Anhang zum Eintragen in Ihren Kalender.

Falls Sie den Termin nicht wahrnehmen können, stornieren Sie ihn bitte rechtzeitig:

<x-mail::button :url="$cancelUrl" color="error">
Termin stornieren
</x-mail::button>

Mit freundlichen Grüßen<br>
{{ $shop['name'] }}
</x-mail::message>
