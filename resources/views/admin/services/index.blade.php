@extends('admin.layout')

@section('title', 'Leistungen')

@section('content')
    <h1>Leistungen</h1>
    <p class="admin-muted">
        Diese Leistungen sind im Buchungsformular wählbar. Die Dauer bestimmt die freien Zeitfenster
        (aufgerundet auf {{ config('shop.booking.slot_step_minutes') }} Minuten). Preis leer lassen, um keinen „ab"-Preis anzuzeigen.
        Inaktive Leistungen sind nicht buchbar, bleiben aber an bestehenden Terminen erhalten.
    </p>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Name / Beschreibung</th>
                    <th scope="col">Dauer (Min.)</th>
                    <th scope="col">ab-Preis (€)</th>
                    <th scope="col">Reihenfolge</th>
                    <th scope="col">Aktiv</th>
                    <th scope="col"><span class="admin-muted">Aktion</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($services as $service)
                    @php($form = 'service-'.$service->id)
                    <tr>
                        <td>
                            <form id="{{ $form }}" method="POST" action="{{ route('admin.services.update', $service) }}">
                                @csrf
                                @method('PUT')
                            </form>
                            <label class="visually-hidden" for="{{ $form }}-name">Name</label>
                            <input id="{{ $form }}-name" form="{{ $form }}" name="name" value="{{ $service->name }}" maxlength="120" required>
                            <label class="visually-hidden" for="{{ $form }}-description">Beschreibung</label>
                            <textarea id="{{ $form }}-description" form="{{ $form }}" name="description" rows="2" maxlength="500">{{ $service->description }}</textarea>
                        </td>
                        <td><input form="{{ $form }}" name="duration_minutes" type="number" min="5" max="600" step="5" value="{{ $service->duration_minutes }}" aria-label="Dauer in Minuten für {{ $service->name }}" required></td>
                        <td><input form="{{ $form }}" name="price_from" inputmode="decimal" value="{{ $service->price_from !== null ? number_format((float) $service->price_from, 2, ',', '') : '' }}" aria-label="ab-Preis für {{ $service->name }}"></td>
                        <td><input form="{{ $form }}" name="sort_order" type="number" min="0" value="{{ $service->sort_order }}" aria-label="Reihenfolge für {{ $service->name }}"></td>
                        <td>
                            <input form="{{ $form }}" type="hidden" name="active" value="0">
                            <input form="{{ $form }}" type="checkbox" name="active" value="1" @checked($service->active) aria-label="{{ $service->name }} aktiv">
                        </td>
                        <td><button form="{{ $form }}" type="submit" class="admin-button admin-button--small">Speichern</button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <section class="admin-card">
        <h2>Neue Leistung</h2>
        <form method="POST" action="{{ route('admin.services.store') }}" class="admin-grid-form">
            @csrf
            <label>Name
                <input name="name" value="{{ old('name') }}" maxlength="120" required>
            </label>
            <label>Beschreibung
                <input name="description" value="{{ old('description') }}" maxlength="500">
            </label>
            <label>Dauer (Min.)
                <input name="duration_minutes" type="number" min="5" max="600" step="5" value="{{ old('duration_minutes', 60) }}" required>
            </label>
            <label>ab-Preis (€)
                <input name="price_from" inputmode="decimal" value="{{ old('price_from') }}" placeholder="leer = kein Preis">
            </label>
            <label>Reihenfolge
                <input name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}">
            </label>
            <label class="admin-checkbox">
                <input type="hidden" name="active" value="0">
                <input type="checkbox" name="active" value="1" checked> Aktiv
            </label>
            <button type="submit" class="admin-button admin-button--primary">Anlegen</button>
        </form>
    </section>
@endsection
