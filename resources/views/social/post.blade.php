<article class="card">
    <div class="post-head">
        <div>
            <a href="{{ route('users.show', $post->user) }}"><strong>{{ $post->user->name }}</strong></a>
            <div class="muted">
                {{ $post->created_at->diffForHumans() }}
                @if ($post->updated_at->gt($post->created_at))
                    · edited
                @endif
            </div>
        </div>
        @if ($socialProfile->id === $post->user_id && auth()->user()->can('social.manage'))
            <div class="inline" style="align-items: flex-start">
                <details style="margin-top: 0">
                    <summary>Edit</summary>
                    <form method="POST" action="{{ route('posts.update', $post) }}" style="margin-top: 8px; min-width: 240px">
                        @csrf
                        @method('PUT')
                        <div class="field" style="margin: 0 0 8px">
                            <label for="edit-post-{{ $post->id }}">Edit post</label>
                            <textarea id="edit-post-{{ $post->id }}" name="body" maxlength="500" required>{{ $post->body }}</textarea>
                        </div>
                        <button type="submit">Save</button>
                    </form>
                </details>
                <form method="POST" action="{{ route('posts.destroy', $post) }}">
                    @csrf
                    @method('DELETE')
                    <button class="danger" type="submit">Delete</button>
                </form>
            </div>
        @elseif ($socialProfile->id !== $post->user_id && auth()->user()->can('social.manage'))
            <details>
                <summary>Report</summary>
                <form method="POST" action="{{ route('posts.report', $post) }}">
                    @csrf
                    <div class="field"><label for="report-{{ $post->id }}">Reason</label><textarea id="report-{{ $post->id }}" name="reason" minlength="5" maxlength="500" required></textarea></div>
                    <button class="danger" type="submit">Submit report</button>
                </form>
            </details>
        @endif
    </div>
    <p class="post-body">{{ $post->body }}</p>
    <div class="post-actions">
        @can('social.manage')
        <form method="POST" action="{{ route('posts.like', $post) }}">
            @csrf
            <button class="{{ $post->likes->isNotEmpty() ? '' : 'secondary' }}" type="submit">
                {{ $post->likes->isNotEmpty() ? '♥ Liked' : '♡ Like' }} · {{ $post->likes_count }}
            </button>
        </form>
        @else
            <span class="muted">{{ $post->likes_count }} likes</span>
        @endcan
        <span class="muted">{{ $post->comments_count }} comments</span>
    </div>
    @foreach ($post->comments as $comment)
        <div class="comment">
            <div class="post-head">
                <a href="{{ route('users.show', $comment->user) }}"><strong>{{ $comment->user->name }}</strong></a>
                @if ($socialProfile->id === $comment->user_id && auth()->user()->can('social.manage'))
                    <form method="POST" action="{{ route('comments.destroy', $comment) }}">
                        @csrf
                        @method('DELETE')
                        <button class="danger" type="submit">Delete</button>
                    </form>
                @endif
            </div>
            <p>{{ $comment->body }}</p>
        </div>
    @endforeach
    @can('social.manage')
    <form method="POST" action="{{ route('comments.store', $post) }}" class="inline" style="width:100%;margin-top:14px">
        @csrf
        <input aria-label="Write a comment" name="body" maxlength="1000" placeholder="Write a comment…" required style="flex:1;min-width:0;padding:10px;border:1px solid #d5dfd6;border-radius:10px">
        <button type="submit">Comment</button>
    </form>
    @endcan
</article>
