{{-- Weekly schedule inputs (EditsWeeklyHours). Needs: $week, $days, $maxRanges, $openLabel, $closedLabel --}}
<div class="admin-table-wrap">
    <table class="admin-table admin-hours__table">
        <thead>
            <tr>
                <th scope="col">Tag</th>
                <th scope="col">{{ $closedLabel }}</th>
                @for ($i = 0; $i < $maxRanges; $i++)
                    <th scope="col">{{ $i === 0 ? $openLabel : 'Zweiter Zeitraum (optional)' }}</th>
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
                            <span class="visually-hidden">{{ $name }}: </span>{{ $closedLabel }}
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
