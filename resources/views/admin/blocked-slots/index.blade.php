@extends('admin.layout')

@section('title', 'Sperrzeiten')

@section('content')
    <h1>Sperrzeiten</h1>
    <p class="admin-muted">Urlaub, Feiertage oder einzelne Zeiträume, in denen keine Online-Termine buchbar sind. Bestehende Termine werden dadurch nicht storniert.</p>

    <section class="admin-card">
        <h2>Neue Sperrzeit</h2>
        <form method="POST" action="{{ route('admin.blocked-slots.store') }}" class="admin-grid-form">
            @csrf
            <label>Von
                <input type="date" name="date_from" value="{{ old('date_from', $today) }}" min="{{ $today }}" required>
            </label>
            <label>Bis (optional)
                <input type="date" name="date_to" value="{{ old('date_to') }}" min="{{ $today }}">
            </label>
            <label class="admin-checkbox">
                <input type="hidden" name="whole_day" value="0">
                <input type="checkbox" name="whole_day" value="1" @checked(old('whole_day', '1') === '1')> Ganzer Tag
            </label>
            <label>Startzeit
                <input type="time" name="start_time" value="{{ old('start_time') }}" step="1800">
            </label>
            <label>Endzeit
                <input type="time" name="end_time" value="{{ old('end_time') }}" step="1800">
            </label>
            <label>Grund (intern)
                <input type="text" name="reason" value="{{ old('reason') }}" maxlength="190" placeholder="z. B. Betriebsurlaub">
            </label>
            <button type="submit" class="admin-button admin-button--primary">Sperren</button>
        </form>
    </section>

    <h2>Kommende Sperrzeiten</h2>
    @if ($blocks->isEmpty())
        <p class="admin-muted">Keine Sperrzeiten eingetragen.</p>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Datum</th>
                        <th scope="col">Zeit</th>
                        <th scope="col">Grund</th>
                        <th scope="col"><span class="admin-muted">Aktion</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($blocks as $block)
                        <tr>
                            <td>{{ $block->date->locale('de')->isoFormat('dd, DD.MM.YYYY') }}</td>
                            <td>{{ $block->isWholeDay() ? 'Ganzer Tag' : substr($block->start_time, 0, 5).'–'.substr($block->end_time, 0, 5).' Uhr' }}</td>
                            <td>{{ $block->reason }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.blocked-slots.destroy', $block) }}" onsubmit="return confirm('Sperrzeit löschen?')">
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
