@extends('admin.layout')

@section('title', 'Terminzeiten')

@section('content')
    <h1>Terminzeiten</h1>
    <p class="admin-muted">
        Zu diesen Uhrzeiten können Kunden online einen Termin buchen, z. B. <strong>10:00, 14:00, 16:00, 18:00</strong>.
        Mehrere Uhrzeiten mit Komma trennen; leer lassen = an diesem Tag keine Online-Termine.
        @if ($blockHours)
            Jede Buchung belegt {{ $blockHours === 1 ? 'eine Stunde' : $blockHours.' Stunden' }} (bei mehreren Leistungen entsprechend länger); überschneidende Uhrzeiten sind dann nicht mehr frei.
        @endif
    </p>
    <p class="admin-muted">
        Die Terminzeiten sind unabhängig von den <a href="{{ route('admin.opening-hours.edit') }}">Öffnungszeiten</a> ({{ implode(' · ', $openingLines) }}).
        Für einzelne Tage (Urlaub, Feiertage) bitte <a href="{{ route('admin.blocked-slots.index') }}">Sperrzeiten</a> verwenden.
        Bereits gebuchte Termine bleiben bei Änderungen bestehen.
    </p>
    @if ($source === 'default')
        <p class="admin-muted">Derzeit gelten die Standard-Terminzeiten (aus den Öffnungszeiten{{ config('shop.booking.earliest_time') ? ', frühestens ab '.config('shop.booking.earliest_time').' Uhr' : '' }}). Mit „Speichern“ werden die Uhrzeiten unten übernommen.</p>
    @endif

    <form method="POST" action="{{ route('admin.booking-hours.update') }}" class="admin-card admin-hours">
        @csrf
        @method('PUT')
        <div class="admin-table-wrap">
            <table class="admin-table admin-hours__table">
                <thead>
                    <tr>
                        <th scope="col">Tag</th>
                        <th scope="col">Uhrzeiten für Online-Termine</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($days as $day => $name)
                        <tr>
                            <th scope="row"><label for="times-{{ $day }}">{{ $name }}</label></th>
                            <td>
                                <input type="text" id="times-{{ $day }}" name="days[{{ $day }}]" class="admin-hours__times"
                                    value="{{ old("days.$day", implode(', ', $times[$day] ?? [])) }}"
                                    placeholder="keine Online-Termine" autocomplete="off" inputmode="text">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <button type="submit" class="admin-button admin-button--primary">Speichern</button>
    </form>

    @if ($source === 'admin')
        <form method="POST" action="{{ route('admin.booking-hours.reset') }}" class="admin-hours__reset"
            onsubmit="return confirm('Terminzeiten auf den Standard zurücksetzen?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="admin-button">Standard wiederherstellen</button>
        </form>
    @endif
@endsection
