@extends('layouts.app')
@section('title', 'Offerings')
@section('content')
<div class="card">
    <h1>Offering schedule</h1>
    <p class="row" style="align-items:center">
        @foreach ($years as $y)
            <a class="btn small shrink {{ $y === $year ? '' : 'secondary' }}" href="{{ route('admin.offerings', ['year' => $y]) }}">{{ $y }}</a>
        @endforeach
    </p>
    <p class="muted">One row per Sabbath (Saturday). Sunset is calculated for the Friday before.</p>

    <table class="admin">
        <thead><tr><th style="width:11rem">Sabbath date</th><th>Offering</th><th style="width:11rem"></th></tr></thead>
        <tbody>
        @forelse ($offerings as $o)
            <tr>
                <td><input form="u{{ $o->id }}" type="date" name="sabbath_date" value="{{ $o->sabbath_date->format('Y-m-d') }}" required></td>
                <td><input form="u{{ $o->id }}" type="text" name="name" value="{{ $o->name }}" maxlength="120" required></td>
                <td>
                    <button form="u{{ $o->id }}" class="btn small" type="submit">Save</button>
                    <button form="d{{ $o->id }}" class="btn small danger" type="submit" onclick="return confirm('Delete this offering?')">Delete</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">No offerings for {{ $year }} yet.</td></tr>
        @endforelse
        <tr>
            <td><input form="add" type="date" name="sabbath_date" value="{{ old('sabbath_date') }}" required></td>
            <td><input form="add" type="text" name="name" value="{{ old('name') }}" placeholder="New offering name" maxlength="120" required></td>
            <td><button form="add" class="btn small" type="submit">Add</button></td>
        </tr>
        </tbody>
    </table>

    <form id="add" method="post" action="{{ route('admin.offerings.store') }}">@csrf</form>
    @foreach ($offerings as $o)
        <form id="u{{ $o->id }}" method="post" action="{{ route('admin.offerings.update', $o) }}">@csrf @method('PUT')</form>
        <form id="d{{ $o->id }}" method="post" action="{{ route('admin.offerings.destroy', $o) }}">@csrf @method('DELETE')</form>
    @endforeach
</div>

<div class="card">
    <h2>Bulk add or update</h2>
    <p class="muted">One per line: <code>date, offering name</code>. Dates must be Saturdays (e.g. <code>2027-01-02, Local Church Budget</code> or <code>1/2/2027, Local Church Budget</code>). An existing date is updated.</p>
    <form method="post" action="{{ route('admin.offerings.bulk') }}">
        @csrf
        <textarea name="lines" placeholder="2028-01-01, Local Church Budget&#10;2028-01-08, Religious Liberty">{{ old('lines') }}</textarea>
        <p><button class="btn" type="submit">Save offerings</button></p>
    </form>
</div>
@endsection
