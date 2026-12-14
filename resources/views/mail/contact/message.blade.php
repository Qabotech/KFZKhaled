<x-mail::message>
# Neue Kontaktanfrage

<x-mail::table>
| | |
|:--|:--|
| Name | {{ $data['name'] }} |
| E-Mail | {{ $data['email'] }} |
| Telefon | {{ $data['phone'] ?? '–' }} |
</x-mail::table>

**Nachricht:**<br>
{!! nl2br(e($data['message'])) !!}

Antworten auf diese E-Mail gehen direkt an {{ $data['name'] }}.
</x-mail::message>
