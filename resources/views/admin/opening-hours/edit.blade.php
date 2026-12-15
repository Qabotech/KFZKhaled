@extends('admin.layout')

@section('title', 'Öffnungszeiten')

@section('content')
    <h1>Öffnungszeiten</h1>
    <p class="admin-muted">
        Werden auf der Website angezeigt.
        Wann Kunden online buchen können, stellen Sie unter <a href="{{ route('admin.booking-hours.edit') }}">Terminzeiten</a> ein.
        Bereits gebuchte Termine bleiben bei Änderungen bestehen.
    </p>
    @if ($source === 'config')
        <p class="admin-muted">Derzeit gelten die Standard-Öffnungszeiten. Mit „Speichern“ werden sie hier verwaltet.</p>
    @endif

    <form method="POST" action="{{ route('admin.opening-hours.update') }}" class="admin-card admin-hours">
        @csrf
        @method('PUT')
        @include('admin.partials.week-table', ['openLabel' => 'Geöffnet', 'closedLabel' => 'Geschlossen'])
        <button type="submit" class="admin-button admin-button--primary">Speichern</button>
    </form>

    @if ($source === 'admin')
        <form method="POST" action="{{ route('admin.opening-hours.reset') }}" class="admin-hours__reset"
            onsubmit="return confirm('Öffnungszeiten auf den Standard zurücksetzen?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="admin-button">Standard wiederherstellen</button>
        </form>
    @endif
@endsection
