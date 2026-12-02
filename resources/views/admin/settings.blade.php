@extends('layouts.app')
@section('title', 'Settings')
@section('content')
<div class="card">
    <h1>Settings</h1>
    <form method="post" action="{{ route('admin.settings.update') }}">
        @csrf @method('PUT')
        <label for="org_name">Organization name (heading on the schedule)</label>
        <input id="org_name" type="text" name="org_name" value="{{ old('org_name', $org_name) }}" maxlength="120" required>
        <label for="schedule_title">Subtitle <span class="muted">— <code>{year}</code> is replaced with the schedule year</span></label>
        <input id="schedule_title" type="text" name="schedule_title" value="{{ old('schedule_title', $schedule_title) }}" maxlength="120" required>
        <p><button class="btn" type="submit">Save</button></p>
    </form>
    <p class="muted">Logo: place <code>logo.svg</code> in the <code>branding/</code> folder of the application (see the README).
        Current logo: {{ \App\Support\Branding::logo() ? basename(\App\Support\Branding::logo()['path']).' found' : 'none found — the schedule is produced without one' }}.</p>
</div>
@endsection
