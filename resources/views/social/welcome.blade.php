@extends('layouts.app')

@section('title', 'Welcome')

@section('content')
    <section class="card hero">
        <p class="muted" style="font-weight:700; letter-spacing:.12em; text-transform:uppercase">A little more connected</p>
        <h1>Good things grow together.</h1>
        <p>Share what’s happening, meet people with something to say and keep up with your community.</p>
        <a class="button" href="{{ route('anyam.sso.redirect') }}">Log in with Anyam</a>
    </section>
@endsection
