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
                                @if ($appointment->vehicle_mileage !== null)
                                    <br>{{ $appointment->mileageLabel() }}
                                @endif
                                @if ($appointment->vehicle_registration_path)
                                    <div class="admin-registration">
                                        @if ($viewer = $appointment->vehicleRegistrationViewer())
                                            <button type="button" class="admin-button admin-button--small"
                                                data-registration-view="{{ route('admin.appointments.registration.show', $appointment) }}"
                                                data-registration-kind="{{ $viewer }}"
                                                data-registration-title="Fahrzeugschein {{ $appointment->vehicle_plate }} ({{ $appointment->reference }})"
                                                data-registration-download="{{ route('admin.appointments.registration', $appointment) }}">
                                                Fahrzeugschein ansehen
                                            </button>
                                        @endif
                                        <a href="{{ route('admin.appointments.registration', $appointment) }}">Herunterladen</a>
                                    </div>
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
                                            @if ($to === 'completed')
                                                {{-- Thank-you mail to the customer; review request only with consent in mind (UWG), so per booking. --}}
                                                <input type="hidden" name="thank_you" value="0">
                                                <input type="hidden" name="review" value="0">
                                                <label class="admin-check"><input type="checkbox" name="thank_you" value="1" checked> Dankes-Mail</label>
                                                <label class="admin-check"><input type="checkbox" name="review" value="1" checked> mit Google-Bewertungsbitte</label>
                                            @endif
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

        <dialog class="admin-viewer" id="registration-viewer" aria-labelledby="registration-viewer-title">
            <div class="admin-viewer__header">
                <h2 id="registration-viewer-title" class="admin-viewer__title"></h2>
                <a class="admin-button admin-button--small" data-viewer-download href="#">Herunterladen</a>
                <a class="admin-button admin-button--small" data-viewer-open href="#" target="_blank" rel="noopener">In neuem Tab öffnen</a>
                <button type="button" class="admin-button admin-button--small" data-viewer-close>Schließen</button>
            </div>
            <div class="admin-viewer__body" data-viewer-body></div>
        </dialog>
        @vite('resources/js/admin/registrationViewer.ts')
    @endif
@endsection
