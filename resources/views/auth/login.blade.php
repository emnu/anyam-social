@extends('layouts.app')

@section('title', 'Log in')

@section('content')
    <section class="card" style="max-width:460px;margin:40px auto">
        <h1>Welcome back</h1>
        <p class="muted">Log in to catch up with your community.</p>
        @if ($errors->any())
            <ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <label class="inline muted"><input type="checkbox" name="remember" value="1"> Remember me</label>
            <p><button type="submit">Log in</button></p>
        </form>
        <p class="muted"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
        <p class="muted">New to Anyam? <a href="{{ route('register') }}">Create an account</a></p>
    </section>
@endsection
