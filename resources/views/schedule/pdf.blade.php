<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>{{ $schedule['title'] }}</title>
<style>
@page { margin: 0.4in 0.5in; }
body { font-family: Helvetica, Arial, sans-serif; color: #000; margin: 0; }
.sched-page { page-break-after: always; margin: 0; }
.sched-page.last { page-break-after: auto; }
@include('schedule._styles')
.sched-head { margin-bottom: 6px; }
</style>
</head>
<body>
@foreach ($schedule['pages'] as $page)
    <div class="sched-page {{ $loop->last ? 'last' : '' }}">
        <table class="sched-head"><tr>
            <td class="logo">@if ($logo)<img src="{{ $logo }}" alt="">@endif</td>
            <td class="titles"><div class="org">{{ $schedule['org'] }}</div><div class="sub">{{ $schedule['title'] }}</div></td>
            <td class="logo"></td>
        </tr></table>
        @include('schedule._table', ['page' => $page])
    </div>
@endforeach
</body>
</html>
