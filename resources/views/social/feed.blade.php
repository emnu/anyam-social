@extends('layouts.app')

@section('title', 'Your feed')

@section('content')
    <section class="card">
        <h1>Your community feed</h1>
        <p class="muted">Share a thought or see what everyone is talking about.</p>
        @if ($errors->any())
            <ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        @can('social.manage')
        <form method="POST" action="{{ route('posts.store') }}">
            @csrf
            <div class="field">
                <label for="body">What’s on your mind?</label>
                <textarea id="body" name="body" maxlength="500" required>{{ old('body') }}</textarea>
            </div>
            <button type="submit">Share post</button>
        </form>
        @endcan
    </section>

    @forelse ($posts as $post)
        @include('social.post', ['post' => $post])
    @empty
        <section class="card">
            <h2>It’s quiet here</h2>
            <p class="muted">Be the first to share something with your community.</p>
        </section>
    @endforelse

    <div class="pagination">
        @if ($posts->previousPageUrl()) <a href="{{ $posts->previousPageUrl() }}">← Newer posts</a> @else <span></span> @endif
        @if ($posts->nextPageUrl()) <a href="{{ $posts->nextPageUrl() }}">Older posts →</a> @endif
    </div>
@endsection
