@extends('layouts.app')
@section('title', $schedule['title'])
@push('head')<style>@include('schedule._styles')</style>@endpush
@section('content')
<p class="noprint row">
    <a class="btn secondary shrink" href="{{ route('home') }}">&larr; Change options</a>
    <a class="btn shrink" href="{{ route('schedule.pdf', $query) }}">Download PDF</a>
    <button class="btn secondary shrink" onclick="window.print()">Print</button>
</p>
@foreach ($schedule['pages'] as $page)
    <div class="card sched-page scroll">
        <table class="sched-head"><tr>
            <td class="logo">@if (\App\Support\Branding::logo())<img src="{{ route('branding.logo') }}" alt="">@endif</td>
            <td class="titles"><div class="org">{{ $schedule['org'] }}</div><div class="sub">{{ $schedule['title'] }}</div></td>
            <td class="logo"></td>
        </tr></table>
        @include('schedule._table', ['page' => $page])
    </div>
@endforeach
@if (empty($schedule['pages']))<div class="alert err">There are no offerings entered for {{ $schedule['year'] }}.</div>@endif
<p class="muted noprint">Times are Friday sunset in each location's local time zone, rounded to the nearest minute.</p>
@endsection
