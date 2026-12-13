@extends('admin.layout')

@section('title', 'Popups')

@section('content')
    @php
        $labels = ['live' => 'Live', 'scheduled' => 'Geplant', 'expired' => 'Abgelaufen', 'off' => 'Aus'];
        $date = fn ($d) => $d?->format('d.m.Y');
    @endphp

    <div class="admin-page-header">
        <h1>Popups</h1>
        <a class="admin-button admin-button--primary" href="{{ route('admin.popups.create') }}">
            <span aria-hidden="true">+</span> Neues Popup
        </a>
    </div>
    <p class="admin-muted">
        Neuigkeiten und Angebote, die auf der Startseite als Fenster erscheinen – einmal pro Besuch.
        Es wird immer nur <strong>ein</strong> Popup gezeigt: das neueste, das eingeschaltet ist und dessen Zeitraum heute gilt.
    </p>

    @if ($popups->isEmpty())
        <section class="admin-card">
            <p>Noch keine Popups. <a href="{{ route('admin.popups.create') }}">Jetzt das erste anlegen.</a></p>
        </section>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Titel</th>
                        <th scope="col">Zeitraum</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="admin-muted">Aktionen</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($popups as $popup)
                        @php $state = $popup->state(); @endphp
                        <tr>
                            <td>
                                <strong>{{ $popup->title }}</strong>
                                @if ($popup->image_path)
                                    <span class="admin-muted">· mit Bild</span>
                                @endif
                                <br><span class="admin-muted">{{ \Illuminate\Support\Str::limit($popup->body, 90) }}</span>
                            </td>
                            <td>
                                @if (! $popup->starts_on && ! $popup->ends_on)
                                    unbegrenzt
                                @else
                                    {{ $date($popup->starts_on) ?? 'ab sofort' }} – {{ $date($popup->ends_on) ?? 'offen' }}
                                @endif
                            </td>
                            <td>
                                <span @class(['admin-badge', 'admin-badge--confirmed' => $state === 'live', 'admin-badge--pending' => $state === 'scheduled', 'admin-badge--cancelled' => in_array($state, ['expired', 'off'], true)])>{{ $labels[$state] }}</span>
                                @if ($current?->is($popup))
                                    <br><span class="admin-muted">wird angezeigt</span>
                                @elseif ($state === 'live')
                                    <br><span class="admin-muted">verdeckt durch ein neueres</span>
                                @endif
                            </td>
                            <td class="admin-popup-actions">
                                <a class="admin-button admin-button--small" href="{{ route('admin.popups.edit', $popup) }}">Bearbeiten</a>
                                <form method="POST" action="{{ route('admin.popups.toggle', $popup) }}">
                                    @csrf
                                    <button type="submit" class="admin-button admin-button--small">{{ $popup->active ? 'Ausschalten' : 'Einschalten' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.popups.destroy', $popup) }}" onsubmit="return confirm('Popup „{{ addslashes($popup->title) }}“ wirklich löschen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="admin-button admin-button--small admin-button--danger">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
