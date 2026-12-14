@extends('admin.layout')

@section('title', 'Termine')

@php
    $actionLabels = ['confirmed' => 'Bestätigen', 'completed' => 'Erledigt', 'cancelled' => 'Stornieren'];
    // A filter is "active" when it differs from the controller defaults (ab heute, Status offen).
    $hasActiveFilters = $filters['from'] !== \Carbon\CarbonImmutable::now(config('shop.timezone'))->toDateString()
        || $filters['to'] !== ''
        || $filters['status'] !== 'open'
        || $filters['q'] !== '';
@endphp

@section('content')
    <h1>Termine</h1>

    <form method="GET" action="{{ route('admin.appointments.index') }}" class="admin-filters" role="search">
        <label>Ab
            <input type="date" name="from" value="{{ $filters['from'] }}" data-de-date>
        </label>
        <label>Bis
            <input type="date" name="to" value="{{ $filters['to'] }}" data-de-date>
        </label>
        <label>Status
            <select name="status">
                <option value="open" @selected($filters['status'] === 'open')>Offen (angefragt + bestätigt)</option>
                <option value="all" @selected($filters['status'] === 'all')>Alle</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </label>
        <label>Suche
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Kennzeichen, Name, Nr.">
        </label>
        <div class="admin-filters__actions">
            <button type="submit" class="admin-button">Filtern</button>
            @if ($hasActiveFilters)
                <a href="{{ route('admin.appointments.index') }}" class="admin-button">Filter zurücksetzen</a>
            @endif
        </div>
    </form>
    @vite('resources/js/admin/dateInput.ts')

    @if ($appointments->isEmpty())
        <p class="admin-muted">Keine Termine für diese Auswahl.</p>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Termin</th>
                        <th scope="col">Kunde</th>
                        <th scope="col">Fahrzeug</th>
                        <th scope="col">Leistungen</th>
                        <th scope="col">Status</th>
                        <th scope="col">Aktionen</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $appointment)
                        @php($start = $appointment->localStart()->locale('de'))
                        <tr>
                            <td>
                                <strong>{{ $start->isoFormat('dd, DD.MM.YYYY') }}</strong><br>
                                {{ $start->format('H:i') }}–{{ $appointment->localEnd()->format('H:i') }} Uhr<br>
                                <span class="admin-muted">{{ $appointment->reference }}</span>
                            </td>
                            <td>
                                {{ $appointment->customer_name }}<br>
                                <a href="tel:{{ preg_replace('/[^+0-9]/', '', $appointment->phone) }}">{{ $appointment->phone }}</a><br>
                                <a href="mailto:{{ $appointment->email }}">{{ $appointment->email }}</a>
                            </td>
                            <td>
                                <strong>{{ $appointment->vehicle_plate }}</strong><br>
                                {{ trim($appointment->vehicle_make.' '.$appointment->vehicle_model) }}
                                @if ($appointment->vehicle_registration_path)
                                    <br><a href="{{ route('admin.appointments.registration', $appointment) }}">Fahrzeugschein herunterladen</a>
                                @endif
                            </td>
                            <td>
                                {{ $appointment->services->pluck('name')->join(', ') }}
                                @if ($appointment->notes)
                                    <br><span class="admin-muted">„{{ $appointment->notes }}"</span>
                                @endif
                            </td>
                            <td>
                                <span class="admin-badge admin-badge--{{ $appointment->status->value }}">{{ $appointment->status->label() }}</span>
                            </td>
                            <td>
                                <div class="admin-actions">
                                    @foreach ($transitions[$appointment->status->value] as $to)
                                        <form method="POST" action="{{ route('admin.appointments.status', $appointment) }}"
                                            @if ($to === 'cancelled') onsubmit="return confirm('Termin {{ $appointment->reference }} wirklich stornieren?')" @endif>
                                            @csrf
                                            <input type="hidden" name="status" value="{{ $to }}">
                                            <button type="submit" @class(['admin-button', 'admin-button--small', 'admin-button--primary' => $to === 'confirmed', 'admin-button--danger' => $to === 'cancelled'])>
                                                {{ $actionLabels[$to] }}
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="admin-pagination">{{ $appointments->links() }}</div>
    @endif
@endsection
