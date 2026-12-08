<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocialFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_auth_and_member_pages_render(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('Good things grow together.');
        $this->get(route('login'))->assertOk()->assertSee('Welcome back');
        $this->get(route('register'))->assertOk()->assertSee('Create your account');
        $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?');

        $member = User::factory()->create();

        $this->actingAs($member)->get(route('feed'))->assertOk()->assertSee('Your community feed');
        $this->get(route('users.show', $member))->assertOk()->assertSee($member->name);
    }

    public function test_a_visitor_can_register_and_reaches_the_feed(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Ari User',
            'email' => 'ari@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ]);

        $response->assertRedirect(route('feed'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'ari@example.com']);
    }

    public function test_members_can_request_and_use_a_password_reset_link(): void
    {
        Notification::fake();
        $member = User::factory()->create(['email' => 'ari@example.com']);

        $this->post(route('password.email'), ['email' => $member->email])
            ->assertSessionHas('status');
        Notification::assertSentTo($member, ResetPassword::class);

        $token = app('auth.password')->broker()->createToken($member);
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $member->email,
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('new-secret-password', $member->fresh()->password));
    }

    public function test_users_can_post_follow_like_comment_and_report(): void
    {
        $member = User::factory()->create();
        $author = User::factory()->create();
        $post = Post::create(['user_id' => $author->id, 'body' => 'A first post']);

        $this->actingAs($member)->post(route('users.follow', $author))->assertRedirect();
        $this->post(route('posts.like', $post))->assertRedirect();
        $this->post(route('comments.store', $post), ['body' => 'A thoughtful reply'])->assertRedirect();
        $this->post(route('posts.report', $post), ['reason' => 'This needs review'])->assertRedirect();
        $this->post(route('users.report', $author), ['reason' => 'Please review this account'])->assertRedirect();
        $this->get(route('feed'))
            ->assertOk()
            ->assertSee('A first post')
            ->assertSee('♥ Liked')
            ->assertSee('A thoughtful reply');

        $this->assertDatabaseHas('follows', ['follower_id' => $member->id, 'followed_id' => $author->id]);
        $this->assertDatabaseHas('post_likes', ['post_id' => $post->id, 'user_id' => $member->id]);
        $this->assertDatabaseHas('comments', ['post_id' => $post->id, 'user_id' => $member->id]);
        $this->assertDatabaseCount('reports', 2);
    }

    public function test_users_cannot_delete_other_members_content_or_follow_themselves(): void
    {
        $member = User::factory()->create();
        $author = User::factory()->create();
        $post = Post::create(['user_id' => $author->id, 'body' => 'Not your post']);
        $comment = Comment::create([
            'post_id' => $post->id,
            'user_id' => $author->id,
            'body' => 'Not your comment',
        ]);

        $this->actingAs($member)
            ->delete(route('posts.destroy', $post))
            ->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertForbidden();
        $this->post(route('users.follow', $member))->assertUnprocessable();
    }

    public function test_members_can_update_their_profile_and_photo(): void
    {
        Storage::fake('public');
        $member = User::factory()->create();

        $response = $this->actingAs($member)->put(route('profile.update'), [
            'name' => 'New Name',
            'bio' => 'Hello from Anyam',
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $response->assertRedirect(route('users.show', $member));
        $member->refresh();
        $this->assertSame('New Name', $member->name);
        $this->assertSame('Hello from Anyam', $member->bio);
        Storage::disk('public')->assertExists($member->avatar_path);
    }
}
