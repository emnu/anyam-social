@extends('layouts.app')

@section('title', $user->name)

@section('content')
    <section class="card">
        <div class="profile-head">
            <div class="inline">
                @if ($user->avatar_path)
                    <img class="avatar" src="{{ \Illuminate\Support\Facades\Storage::url($user->avatar_path) }}" alt="{{ $user->name }}’s profile photo">
                @else
                    <div class="avatar" aria-hidden="true"></div>
                @endif
                <div>
                    <h1 style="margin:0">{{ $user->name }}</h1>
                    <p class="muted" style="margin:4px 0">{{ $user->followers_count }} followers · {{ $user->following_count }} following</p>
                </div>
            </div>
            @if ($socialProfile->id !== $user->id && auth()->user()->can('social.manage'))
                @if ($isFollowing)
                    <form method="POST" action="{{ route('users.unfollow', $user) }}">
                        @csrf
                        @method('DELETE')
                        <button class="secondary" type="submit">Following</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('users.follow', $user) }}">
                        @csrf
                        <button type="submit">Follow</button>
                    </form>
                @endif
            @endif
        </div>
        @if ($user->bio)
            <p style="white-space:pre-wrap">{{ $user->bio }}</p>
        @endif
        @if ($socialProfile->id !== $user->id && auth()->user()->can('social.manage'))
            <details>
                <summary>Report this account</summary>
                <form method="POST" action="{{ route('users.report', $user) }}">
                    @csrf
                    <div class="field"><label for="user-report-reason">What should we review?</label><textarea id="user-report-reason" name="reason" minlength="5" maxlength="500" required></textarea></div>
                    <button class="danger" type="submit">Submit report</button>
                </form>
            </details>
        @endif
    </section>

    @if ($socialProfile->id === $user->id && auth()->user()->can('social.manage'))
        <section class="card">
            <h2>Edit your profile</h2>
            @if ($errors->any())
                <ul class="errors">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            @endif
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="field"><label for="profile-name">Name</label><input id="profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="80" required></div>
                <div class="field"><label for="bio">Bio</label><textarea id="bio" name="bio" maxlength="160">{{ old('bio', $user->bio) }}</textarea></div>
                <div class="field"><label for="avatar">Profile photo</label><input id="avatar" name="avatar" type="file" accept="image/*"></div>
                <button type="submit">Save profile</button>
            </form>
        </section>
    @endif

    <h2 style="margin:28px 4px 14px">Posts by {{ $user->name }}</h2>
    @forelse ($posts as $post)
        @include('social.post', ['post' => $post])
    @empty
        <section class="card"><p class="muted">No posts yet.</p></section>
    @endforelse
    <div class="pagination">
        @if ($posts->previousPageUrl()) <a href="{{ $posts->previousPageUrl() }}">← Newer posts</a> @else <span></span> @endif
        @if ($posts->nextPageUrl()) <a href="{{ $posts->nextPageUrl() }}">Older posts →</a> @endif
    </div>
@endsection
