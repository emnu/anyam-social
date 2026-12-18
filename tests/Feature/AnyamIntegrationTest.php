<?php

namespace Tests\Feature;

use App\Models\SocialProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AnyamIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_authentication_tables_are_removed(): void
    {
        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('password_reset_tokens'));
    }

    public function test_anyam_user_without_view_permission_cannot_access_feed(): void
    {
        $this->withSession(['anyam.sso.user' => [
            'id' => 'no-access',
            'name' => 'No Access',
            'email' => 'no-access@example.com',
            'permissions' => [],
        ]])->get(route('feed'))->assertForbidden();
    }

    public function test_viewer_can_read_but_cannot_manage_posts(): void
    {
        $author = SocialProfile::factory()->create();
        $post = $author->posts()->create(['body' => 'Visible to viewers']);
        $this->withSession(['anyam.sso.user' => [
            'id' => 'viewer',
            'name' => 'Viewer',
            'email' => 'viewer@example.com',
            'permissions' => ['social.view'],
        ]]);

        $this->get(route('feed'))->assertOk()
            ->assertSee('Visible to viewers')
            ->assertDontSee('Share post')
            ->assertDontSee('Write a comment')
            ->assertDontSee('Report');
        $this->post(route('posts.store'), ['body' => 'Not allowed'])->assertForbidden();
        $this->post(route('posts.like', $post))->assertForbidden();
        $this->post(route('users.follow', $author))->assertForbidden();
        $this->assertDatabaseCount('posts', 1);
        $this->assertDatabaseCount('post_likes', 0);
    }

    public function test_guests_are_redirected_to_anyam_sso(): void
    {
        $this->get(route('feed'))->assertRedirect(route('anyam.sso.redirect'));
    }

    public function test_proxy_prefix_is_included_in_sign_in_links(): void
    {
        $this->withHeaders(['X-Forwarded-Prefix' => '/social'])
            ->get('http://dev.anyam.localhost/')
            ->assertOk()
            ->assertSee('href="http://dev.anyam.localhost/social/auth/anyam/redirect"', false);
    }

    public function test_proxy_prefix_is_included_in_the_sso_callback_url(): void
    {
        config(['anyam.redirect_uri' => null, 'anyam.auth_url' => 'https://anyam.test']);

        $response = $this->withHeaders(['X-Forwarded-Prefix' => '/social'])
            ->get('http://dev.anyam.localhost/auth/anyam/redirect');

        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('http://dev.anyam.localhost/social/auth/anyam/callback', $query['redirect_uri']);
    }

    public function test_proxy_prefix_is_included_in_the_guest_feed_redirect(): void
    {
        $this->withHeaders(['X-Forwarded-Prefix' => '/social'])
            ->get('http://dev.anyam.localhost/feed')
            ->assertRedirect('http://dev.anyam.localhost/social/auth/anyam/redirect');
    }

    public function test_legacy_local_session_does_not_authenticate_with_anyam(): void
    {
        $this->get(route('home'))->assertSee('Log in with Anyam');
        $this->get(route('feed'))->assertRedirect(route('anyam.sso.redirect'));
    }

    public function test_anyam_user_can_create_a_post_with_a_local_profile(): void
    {
        $this->withSession(['anyam.sso.user' => [
            'id' => 'anyam-user-1',
            'name' => 'Anyam Member',
            'email' => 'member@example.com',
            'status' => 'active',
            'permissions' => ['social.view', 'social.manage'],
        ]])->post(route('posts.store'), ['body' => 'Hello from Anyam'])
            ->assertRedirect(route('feed'));

        $this->assertDatabaseHas('social_profiles', ['anyam_id' => 'anyam-user-1']);
        $this->assertDatabaseHas('posts', [
            'user_id' => SocialProfile::where('anyam_id', 'anyam-user-1')->firstOrFail()->id,
            'body' => 'Hello from Anyam',
        ]);
    }

    public function test_sdk_callback_authenticates_and_opens_the_feed(): void
    {
        config([
            'anyam.internal_url' => 'https://anyam.test',
            'anyam.client_id' => 'social-client',
            'anyam.redirect_uri' => 'https://social.test/auth/anyam/callback',
            'anyam.app_slug' => 'social',
            'anyam.environment' => 'dev',
            'anyam.signing_secret' => 'test-signing-secret',
        ]);
        Http::fake([
            'https://anyam.test/oauth/token' => Http::response(['access_token' => 'test-token']),
            'https://anyam.test/api/v1/sso/userinfo*' => Http::response([
                'sub' => 'anyam-oauth-user',
                'name' => 'OAuth Member',
                'email' => 'oauth@example.com',
                'status' => 'active',
                'permissions' => ['social.view', 'social.manage'],
            ]),
        ]);

        $this->withSession([
            'anyam.oauth.states' => ['test-state' => ['verifier' => 'test-verifier', 'expires_at' => time() + 600]],
            'anyam.intended' => route('feed'),
        ])->get(route('anyam.sso.callback', ['state' => 'test-state', 'code' => 'test-code']))
            ->assertRedirect(route('feed'));

        Http::assertSent(function ($request) {
            $timestamp = $request->header('X-Anyam-Timestamp')[0] ?? '';

            return str_starts_with($request->url(), 'https://anyam.test/api/v1/sso/userinfo')
                && $timestamp !== ''
                && $request->hasHeader(
                    'X-Anyam-Signature',
                    hash_hmac('sha256', $timestamp.'.social.dev', 'test-signing-secret'),
                );
        });

        $this->get(route('feed'))->assertOk()->assertSee('Your community feed');
        $this->assertDatabaseHas('social_profiles', ['anyam_id' => 'anyam-oauth-user']);
    }

    public function test_an_existing_social_profile_is_found_by_anyam_id(): void
    {
        $member = SocialProfile::factory()->create(['anyam_id' => 'anyam-user-3']);

        $this->withSession(['anyam.sso.user' => [
            'id' => 'anyam-user-3',
            'name' => 'Updated Anyam Name',
            'email' => 'new-email@example.com',
            'status' => 'active',
            'permissions' => ['social.view', 'social.manage'],
        ]])->post(route('posts.store'), ['body' => 'A post from an existing profile'])
            ->assertRedirect(route('feed'));

        $this->assertDatabaseHas('posts', ['user_id' => $member->id, 'body' => 'A post from an existing profile']);
        $this->assertDatabaseCount('social_profiles', 1);
    }

    public function test_inactive_anyam_users_cannot_access_the_feed(): void
    {
        $this->withSession(['anyam.sso.user' => [
            'id' => 'anyam-user-4',
            'name' => 'Inactive Member',
            'email' => 'inactive@example.com',
            'status' => 'inactive',
            'permissions' => ['social.view'],
        ]])->get(route('feed'))->assertForbidden();
    }

    public function test_anyam_user_without_a_name_cannot_create_a_profile(): void
    {
        $this->withSession(['anyam.sso.user' => [
            'id' => 'anyam-user-6',
            'name' => '',
            'email' => '',
            'status' => 'active',
            'permissions' => ['social.view'],
        ]])->get(route('feed'))->assertUnprocessable();
    }

    public function test_sdk_logout_returns_to_welcome_page(): void
    {
        $this->withSession(['anyam.sso.user' => [
            'id' => 'anyam-user-5',
            'name' => 'Anyam Member',
            'email' => 'member@example.com',
            'status' => 'active',
        ]])->post(route('anyam.sso.logout'))->assertRedirect(route('home'));

        $this->get(route('feed'))->assertRedirect(route('anyam.sso.redirect'));
    }

    public function test_sdk_health_endpoint_identifies_the_app(): void
    {
        $this->get('/_anyam/health')->assertOk()->assertJsonPath('app', 'social');
    }

    public function test_sdk_diagnostics_requires_a_platform_signature(): void
    {
        $this->get('/_anyam/diagnostics')->assertUnauthorized();
    }
}
