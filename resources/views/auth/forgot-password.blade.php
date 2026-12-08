@extends('layouts.app')

@section('title', 'Reset your password')

@section('content')
    <section class="card" style="max-width:460px;margin:40px auto">
        <h1>Forgot your password?</h1>
        <p class="muted">Enter your email and we’ll send a reset link.</p>
        @if ($errors->any())
            <ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
            </div>
            <button type="submit">Send reset link</button>
        </form>
    </section>
@endsection
