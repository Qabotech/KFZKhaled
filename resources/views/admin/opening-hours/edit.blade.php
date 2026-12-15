@extends('admin.layout')

@section('title', 'Öffnungszeiten')

@section('content')
    <h1>Öffnungszeiten</h1>
    <p class="admin-muted">
        Gelten für die Online-Terminbuchung und werden auf der Startseite angezeigt.
        Für einzelne Tage (Urlaub, Feiertage) bitte <a href="{{ route('admin.blocked-slots.index') }}">Sperrzeiten</a> verwenden.
        Bereits gebuchte Termine bleiben bei Änderungen bestehen.
        @if (config('shop.booking.earliest_time'))
            Online-Termine beginnen frühestens um <strong>{{ config('shop.booking.earliest_time') }} Uhr</strong>, auch wenn die Werkstatt früher öffnet.
        @endif
    </p>
    @if ($source === 'config')
        <p class="admin-muted">Derzeit gelten die Standard-Öffnungszeiten. Mit „Speichern“ werden sie hier verwaltet.</p>
    @endif

    <form method="POST" action="{{ route('admin.opening-hours.update') }}" class="admin-card admin-hours">
        @csrf
        @method('PUT')
        <div class="admin-table-wrap">
            <table class="admin-table admin-hours__table">
                <thead>
                    <tr>
                        <th scope="col">Tag</th>
                        <th scope="col">Geschlossen</th>
                        @for ($i = 0; $i < $maxRanges; $i++)
                            <th scope="col">{{ $i === 0 ? 'Geöffnet' : 'Zweiter Zeitraum (optional)' }}</th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @foreach ($days as $day => $name)
                        @php($closed = old("days.$day.closed", $week[$day] === [] ? '1' : '0') === '1')
                        <tr @class(['admin-hours__row', 'is-closed' => $closed])>
                            <th scope="row">{{ $name }}</th>
                            <td>
                                <label class="admin-checkbox">
                                    <input type="hidden" name="days[{{ $day }}][closed]" value="0">
                                    <input type="checkbox" name="days[{{ $day }}][closed]" value="1" @checked($closed)>
                                    <span class="visually-hidden">{{ $name }} </span>geschlossen
                                </label>
                            </td>
                            @for ($i = 0; $i < $maxRanges; $i++)
                                <td>
                                    <div class="admin-hours__range">
                                        <input type="time" name="days[{{ $day }}][ranges][{{ $i }}][open]" step="900"
                                            value="{{ old("days.$day.ranges.$i.open", $week[$day][$i][0] ?? '') }}"
                                            aria-label="{{ $name }}, Zeitraum {{ $i + 1 }}: von">
                                        <span aria-hidden="true">–</span>
                                        <input type="time" name="days[{{ $day }}][ranges][{{ $i }}][close]" step="900"
                                            value="{{ old("days.$day.ranges.$i.close", $week[$day][$i][1] ?? '') }}"
                                            aria-label="{{ $name }}, Zeitraum {{ $i + 1 }}: bis">
                                    </div>
                                </td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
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
