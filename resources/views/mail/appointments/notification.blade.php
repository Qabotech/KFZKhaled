<x-mail::message>
@if ($cancelled)
# Termin vom Kunden storniert
@else
# Neue Online-Terminbuchung
@endif

<x-mail::table>
| | |
|:--|:--|
| Buchungsnummer | {{ $appointment->reference }} |
| Status | {{ $appointment->status->label() }} |
| Termin | {{ $start->isoFormat('dd, D.M.YYYY') }}, {{ $start->format('H:i') }}–{{ $end->format('H:i') }} Uhr |
| Leistungen | {{ $appointment->services->pluck('name')->join(', ') }} |
| Kennzeichen | {{ $appointment->vehicle_plate }} |
| Fahrzeug | {{ trim($appointment->vehicle_make.' '.$appointment->vehicle_model) }} |
@if ($appointment->vehicle_mileage !== null)
| Kilometerstand | {{ $appointment->mileageLabel() }} |
@endif
@if ($hasRegistration)
| Fahrzeugschein | im Anhang |
@endif
| Name | {{ $appointment->customer_name }} |
| E-Mail | {{ $appointment->email }} |
| Telefon | {{ $appointment->phone }} |
</x-mail::table>

@if ($appointment->notes)
**Anmerkungen:**<br>
{{ $appointment->notes }}
@endif

Antworten auf diese E-Mail gehen direkt an den Kunden.
</x-mail::message>
