<?php

use App\Models\SocialProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->whereNull('anyam_id')->orWhere('anyam_id', '')->exists()) {
            throw new RuntimeException('Link every local user to an Anyam ID before migrating social profiles.');
        }

        Schema::rename('users', 'social_profiles');

        Schema::table('social_profiles', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
            $table->dropColumn(['email', 'email_verified_at', 'password', 'remember_token']);
        });

        DB::table('reports')->where('reportable_type', 'App\\Models\\User')
            ->update(['reportable_type' => SocialProfile::class]);

        Schema::table('sessions', function (Blueprint $table) {
            $table->string('user_id', 64)->nullable()->change();
        });

        Schema::dropIfExists('password_reset_tokens');
    }

    public function down(): void
    {
        throw new RuntimeException('Restoring local authentication requires a backup.');
    }
};
