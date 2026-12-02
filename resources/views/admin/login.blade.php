@extends('layouts.app')
@section('title', 'Admin login')
@section('content')
<div class="card" style="max-width: 420px; margin-inline: auto">
    <h1>Admin login</h1>
    <form method="post" action="{{ route('login') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required>
        <label style="font-weight:400"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <p><button class="btn" type="submit">Log in</button></p>
    </form>
</div>
@endsection
