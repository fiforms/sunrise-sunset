<table class="sched {{ $class ?? '' }}">
    <thead>
        <tr>
            <th colspan="2"></th>
            <th class="title">Offering Schedule</th>
            @foreach ($page['columns'] as $col)
                <th class="col">{{ $col['line1'] }}@if ($col['line2'] !== '')<br>{{ $col['line2'] }}@endif</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($page['months'] as $mi => $month)
            @foreach ($month['rows'] as $ri => $row)
                <tr class="{{ $ri === 0 && $mi > 0 ? 'first' : '' }} {{ $loop->last && $loop->parent->last ? 'last-month' : '' }}">
                    <td class="mo">@if ($ri === 0)<b>{{ $month['name'] }}</b>@endif</td>
                    <td class="day">{{ $row['day'] }}</td>
                    <td class="name">{{ $row['name'] }}</td>
                    @foreach ($row['times'] as $t)<td class="tm">{{ $t }}</td>@endforeach
                </tr>
            @endforeach
        @endforeach
    </tbody>
</table>
