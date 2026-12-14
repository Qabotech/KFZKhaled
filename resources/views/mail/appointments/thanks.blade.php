<x-mail::message>
# Vielen Dank, {{ $appointment->customer_name }}!

schön, dass Sie uns Ihr Fahrzeug anvertraut haben. Die Arbeiten an Ihrem **{{ trim($appointment->vehicle_make.' '.$appointment->vehicle_model) }}** ({{ $appointment->vehicle_plate }}) sind abgeschlossen – wir wünschen Ihnen allzeit gute und sichere Fahrt.

<x-mail::table>
| | |
|:--|:--|
| Buchungsnummer | {{ $appointment->reference }} |
| Leistungen | {{ $appointment->services->pluck('name')->join(', ') }} |
</x-mail::table>

Auf alle ausgeführten Arbeiten erhalten Sie **1 Jahr Garantie**. Sollte etwas nicht so sein, wie es sein soll, melden Sie sich einfach bei uns.

@if ($askForReview)
<x-mail::panel>
**Waren Sie zufrieden?**<br>
Als kleiner Meisterbetrieb freuen wir uns sehr über eine kurze Bewertung bei Google. Sie hilft anderen Autofahrern aus der Region – und dauert nur eine Minute.
</x-mail::panel>

<x-mail::button :url="$reviewUrl" color="primary">
⭐ Jetzt bei Google bewerten
</x-mail::button>

Vielen Dank für Ihre Unterstützung!
@endif

Für Ihren nächsten Termin sind wir gerne wieder für Sie da – online unter [{{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')) }}/termin]({{ rtrim(config('app.url'), '/') }}/termin) oder telefonisch unter {{ $shop['phone'] }}.

Mit freundlichen Grüßen<br>
{{ $shop['name'] }}<br>
{{ $shop['address']['street'] }}, {{ $shop['address']['zip_city'] }}

@if ($askForReview)
<x-mail::subcopy>
Sie möchten keine Bewertungsanfragen mehr von uns erhalten? Antworten Sie einfach kurz auf diese E-Mail.
</x-mail::subcopy>
@endif
</x-mail::message>
