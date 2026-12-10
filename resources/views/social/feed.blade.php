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

    <section class="card" style="padding: 14px 18px">
        <div class="post-head" style="flex-wrap: wrap">
            <div class="inline">
                <a class="button {{ $filter === 'all' ? '' : 'secondary' }}" href="{{ route('feed', array_filter(['q' => $search])) }}">All posts</a>
                <a class="button {{ $filter === 'following' ? '' : 'secondary' }}" href="{{ route('feed', array_filter(['filter' => 'following', 'q' => $search])) }}">Following</a>
            </div>
            <form method="GET" action="{{ route('feed') }}" class="inline" style="flex: 1; justify-content: flex-end; min-width: 220px">
                @if ($filter === 'following')
                    <input type="hidden" name="filter" value="following">
                @endif
                <input aria-label="Search posts" name="q" value="{{ $search }}" placeholder="Search posts or people…" style="flex: 1; max-width: 260px; padding: 8px 11px; border: 1px solid #d5dfd6; border-radius: 10px; background: #fbfcfb">
                <button type="submit">Search</button>
                @if ($search !== '' || $filter === 'following')
                    <a class="button secondary" href="{{ route('feed') }}">Clear</a>
                @endif
            </form>
        </div>
    </section>

    @forelse ($posts as $post)
        @include('social.post', ['post' => $post])
    @empty
        <section class="card">
            <h2>{{ $search !== '' || $filter === 'following' ? 'No matching posts' : 'It’s quiet here' }}</h2>
            <p class="muted">{{ $search !== '' || $filter === 'following' ? 'Try another search or switch back to all posts.' : 'Be the first to share something with your community.' }}</p>
        </section>
    @endforelse

    <div class="pagination">
        @if ($posts->previousPageUrl()) <a href="{{ $posts->previousPageUrl() }}">← Newer posts</a> @else <span></span> @endif
        @if ($posts->nextPageUrl()) <a href="{{ $posts->nextPageUrl() }}">Older posts →</a> @endif
    </div>
@endsection
