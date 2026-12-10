<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\SocialProfile;
use Illuminate\Http\Request;
use RuntimeException;

class SocialController extends Controller
{
    public function feed(Request $request)
    {
        $profile = $request->attributes->get('socialProfile');
        $filter = $request->string('filter')->toString() === 'following' ? 'following' : 'all';
        $search = trim($request->string('q')->toString());

        $posts = Post::with([
            'user',
            'comments.user',
            'likes' => fn ($query) => $query->whereKey($profile->getKey()),
        ])
            ->withCount(['likes', 'comments'])
            ->when($filter === 'following', fn ($query) => $query->whereIn(
                'user_id',
                $profile->following()->select('social_profiles.id')
            ))
            ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('body', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$search.'%'));
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('social.feed', compact('posts', 'filter', 'search'));
    }

    public function storePost(Request $request)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:500'],
        ]);

        $request->attributes->get('socialProfile')->posts()->create($validated);

        return redirect()->route('feed')->with('status', 'Your post is live.');
    }

    public function updatePost(Request $request, Post $post)
    {
        abort_unless($post->user_id === $request->attributes->get('socialProfile')->id, 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:500'],
        ]);

        $post->update($validated);

        return redirect()->back()->with('status', 'Post updated.');
    }

    public function destroyPost(Request $request, Post $post)
    {
        abort_unless($post->user_id === $request->attributes->get('socialProfile')->id, 403);
        $post->delete();

        return redirect()->back()->with('status', 'Post deleted.');
    }

    public function profile(Request $request, SocialProfile $user)
    {
        $posts = $user->posts()->with([
            'user',
            'comments.user',
            'likes' => fn ($query) => $query->whereKey($request->attributes->get('socialProfile')->getKey()),
        ])->withCount(['likes', 'comments'])->latest()->paginate(10);

        $user->loadCount(['followers', 'following']);
        $isFollowing = $request->attributes->get('socialProfile')->following()->whereKey($user->getKey())->exists();

        return view('social.profile', compact('user', 'posts', 'isFollowing'));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:160'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $user = $request->attributes->get('socialProfile');
        $user->name = $validated['name'];
        $user->bio = $validated['bio'] ?? null;

        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('avatars', 'public');

            if ($avatarPath === false) {
                throw new RuntimeException('Unable to store the profile photo.');
            }

            $user->avatar_path = $avatarPath;
        }

        $user->save();

        return redirect()->route('users.show', $user)->with('status', 'Profile updated.');
    }

    public function follow(Request $request, SocialProfile $user)
    {
        $profile = $request->attributes->get('socialProfile');
        abort_if($profile->is($user), 422, 'You cannot follow yourself.');
        $profile->following()->syncWithoutDetaching([$user->id]);

        return redirect()->back()->with('status', 'You are now following '.$user->name.'.');
    }

    public function unfollow(Request $request, SocialProfile $user)
    {
        $request->attributes->get('socialProfile')->following()->detach($user->id);

        return redirect()->back()->with('status', 'You unfollowed '.$user->name.'.');
    }

    public function toggleLike(Request $request, Post $post)
    {
        $post->likes()->toggle($request->attributes->get('socialProfile')->id);

        return redirect()->back();
    }

    public function storeComment(Request $request, Post $post)
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $post->comments()->create([
            'user_id' => $request->attributes->get('socialProfile')->id,
            'body' => $validated['body'],
        ]);

        return redirect()->back()->with('status', 'Comment added.');
    }

    public function destroyComment(Request $request, Comment $comment)
    {
        abort_unless($comment->user_id === $request->attributes->get('socialProfile')->id, 403);
        $comment->delete();

        return redirect()->back()->with('status', 'Comment deleted.');
    }

    public function reportPost(Request $request, Post $post)
    {
        return $this->saveReport($request, $post);
    }

    public function reportUser(Request $request, SocialProfile $user)
    {
        abort_if($request->attributes->get('socialProfile')->is($user), 422, 'You cannot report yourself.');

        return $this->saveReport($request, $user);
    }

    private function saveReport(Request $request, Post|SocialProfile $reportable)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        Report::updateOrCreate([
            'reporter_id' => $request->attributes->get('socialProfile')->id,
            'reportable_type' => $reportable->getMorphClass(),
            'reportable_id' => $reportable->getKey(),
        ], [
            'reason' => $validated['reason'],
        ]);

        return redirect()->back()->with('status', 'Report submitted for review.');
    }
}
