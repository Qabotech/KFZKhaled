@extends('admin.layout')

@section('title', 'Statistik')

@php
    $statusLabels = collect(\App\Enums\AppointmentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]);
    $maxBooked = max(1, collect($months)->max('booked'));
    $maxService = max(1, (int) $services->max('bookings'));
@endphp

@section('content')
    <h1>Statistik</h1>
    <p class="admin-muted">Termine der letzten {{ $retentionMonths }} Monate: erledigte und stornierte Termine werden danach automatisch gelöscht (Datenschutz).</p>

    <h2 class="admin-stats-heading">Termine</h2>
    <div class="admin-stats">
        <div class="admin-stat"><span class="admin-stat__value">{{ $appointments['byStatus']['completed'] }}</span><span class="admin-stat__label">Erledigt</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $appointments['upcoming'] }}</span><span class="admin-stat__label">Anstehend (angefragt + bestätigt)</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $appointments['doneThisMonth'] }}</span><span class="admin-stat__label">Erledigt diesen Monat</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $appointments['total'] }}</span><span class="admin-stat__label">Termine gesamt</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $appointments['cancelRate'] === null ? '–' : $appointments['cancelRate'].' %' }}</span><span class="admin-stat__label">Stornoquote</span></div>
    </div>

    <div class="admin-stats admin-stats--small">
        @foreach ($appointments['byStatus'] as $status => $count)
            <div class="admin-stat">
                <span class="admin-stat__value">{{ $count }}</span>
                <span class="admin-badge admin-badge--{{ $status }}">{{ $statusLabels[$status] }}</span>
            </div>
        @endforeach
    </div>

    <h2 class="admin-stats-heading">Kunden</h2>
    <div class="admin-stats">
        <div class="admin-stat"><span class="admin-stat__value">{{ $appointments['distinctCustomers'] }}</span><span class="admin-stat__label">Kunden mit Termin (nach E-Mail)</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $appointments['returning'] }}</span><span class="admin-stat__label">Stammkunden (2+ Termine)</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $customers['total'] }}</span><span class="admin-stat__label">Kundenkonten</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $customers['verified'] }}</span><span class="admin-stat__label">Konten mit bestätigter E-Mail</span></div>
        <div class="admin-stat"><span class="admin-stat__value">{{ $customers['new30'] }}</span><span class="admin-stat__label">Neue Konten (30 Tage)</span></div>
    </div>

    <div class="admin-stats-columns">
        <section class="admin-card">
            <h2 class="admin-stats-heading">Pro Monat</h2>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Monat</th><th>Termine</th><th>Erledigt</th><th>Storniert</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($months as $m)
                            <tr>
                                <td>{{ $m['label'] }}</td>
                                <td>
                                    <span class="admin-bar"><span style="width: {{ round($m['booked'] / $maxBooked * 100) }}%"></span></span>
                                    {{ $m['booked'] }}
                                </td>
                                <td>{{ $m['completed'] }}</td>
                                <td>{{ $m['cancelled'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="admin-card">
            <h2 class="admin-stats-heading">Beliebteste Leistungen</h2>
            @if ($services->isEmpty())
                <p class="admin-muted">Noch keine bestätigten oder erledigten Termine.</p>
            @else
                <table class="admin-table">
                    <thead><tr><th>Leistung</th><th>Termine</th></tr></thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td>{{ $service->name }}</td>
                                <td>
                                    <span class="admin-bar"><span style="width: {{ round($service->bookings / $maxService * 100) }}%"></span></span>
                                    {{ $service->bookings }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="admin-muted">Gezählt: bestätigte und erledigte Termine.</p>
            @endif
        </section>
    </div>
@endsection
