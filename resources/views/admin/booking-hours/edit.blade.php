@extends('admin.layout')

@section('title', 'Terminzeiten')

@section('content')
    <h1>Terminzeiten</h1>
    <p class="admin-muted">
        In diesen Zeiten können Kunden online Termine buchen. Ein Termin muss bis zum Ende des Zeitraums abgeschlossen sein.
        Die Terminzeiten sind unabhängig von den <a href="{{ route('admin.opening-hours.edit') }}">Öffnungszeiten</a> und werden dort nicht angezeigt.
        Für einzelne Tage (Urlaub, Feiertage) bitte <a href="{{ route('admin.blocked-slots.index') }}">Sperrzeiten</a> verwenden.
        Bereits gebuchte Termine bleiben bei Änderungen bestehen.
    </p>
    <p class="admin-muted">Zum Vergleich, Öffnungszeiten: {{ implode(' · ', $openingLines) }}</p>
    @if ($source === 'default')
        <p class="admin-muted">Derzeit gelten die Standard-Terminzeiten (Öffnungszeiten{{ config('shop.booking.earliest_time') ? ', frühestens ab '.config('shop.booking.earliest_time').' Uhr' : '' }}). Mit „Speichern“ werden sie hier verwaltet.</p>
    @endif

    <form method="POST" action="{{ route('admin.booking-hours.update') }}" class="admin-card admin-hours">
        @csrf
        @method('PUT')
        @include('admin.partials.week-table', ['openLabel' => 'Termine möglich', 'closedLabel' => 'Keine Termine'])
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
