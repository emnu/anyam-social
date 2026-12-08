<?php

namespace Tests\Feature;

use App\Models\SocialProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class SocialProfileMigrationTest extends TestCase
{
    private string $originalConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = DB::getDefaultConnection();
        config(['database.connections.social_legacy_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        DB::setDefaultConnection('social_legacy_test');

        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        (require database_path('migrations/2026_12_08_000000_create_social_features_tables.php'))->up();
        (require database_path('migrations/2026_12_09_000000_add_anyam_id_to_users_table.php'))->up();
    }

    protected function tearDown(): void
    {
        DB::purge('social_legacy_test');
        DB::setDefaultConnection($this->originalConnection);
        parent::tearDown();
    }

    public function test_migration_blocks_unlinked_accounts_without_changing_tables(): void
    {
        DB::table('users')->insert(['name' => 'Member', 'email' => 'member@example.com', 'password' => 'hash']);

        try {
            (require database_path('migrations/2026_12_09_000001_replace_local_users_with_social_profiles.php'))->up();
            $this->fail('The migration should reject unlinked users.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Link every local user', $exception->getMessage());
        }

        $this->assertTrue(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasTable('social_profiles'));
    }

    public function test_migration_preserves_linked_content_and_removes_local_credentials(): void
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Member',
            'email' => 'member@example.com',
            'password' => 'hash',
            'anyam_id' => 'anyam-member',
        ]);
        DB::table('posts')->insert(['id' => 42, 'user_id' => $id, 'body' => 'Preserved']);
        DB::table('reports')->insert([
            'reporter_id' => $id,
            'reportable_type' => 'App\\Models\\User',
            'reportable_id' => $id,
            'reason' => 'Review',
        ]);

        (require database_path('migrations/2026_12_09_000001_replace_local_users_with_social_profiles.php'))->up();

        $this->assertFalse(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasColumn('social_profiles', 'password'));
        $this->assertFalse(Schema::hasColumn('social_profiles', 'email'));
        $this->assertDatabaseHas('social_profiles', ['id' => $id, 'anyam_id' => 'anyam-member'], 'social_legacy_test');
        $this->assertDatabaseHas('posts', ['id' => 42, 'user_id' => $id], 'social_legacy_test');
        $this->assertDatabaseHas('reports', ['reportable_type' => SocialProfile::class], 'social_legacy_test');
        $this->assertSame([], DB::connection('social_legacy_test')->select('PRAGMA foreign_key_check'));
    }
}
