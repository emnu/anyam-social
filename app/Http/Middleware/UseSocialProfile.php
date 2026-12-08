<?php

namespace App\Http\Middleware;

use Anyam\Sdk\AnyamManager;
use App\Models\SocialProfile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UseSocialProfile
{
    public function __construct(private readonly AnyamManager $anyam) {}

    public function handle(Request $request, Closure $next): Response
    {
        $identity = $this->anyam->user();
        abort_if($identity === null || $identity->status !== 'active', 403, 'An active Anyam account is required.');
        abort_if(
            trim($identity->id) === ''
            || mb_strlen($identity->id) > 64
            || trim($identity->name) === ''
            || mb_strlen($identity->name) > 255,
            422,
            'Your Anyam account must have a valid ID and name.',
        );

        $profile = SocialProfile::firstOrCreate(['anyam_id' => $identity->id], ['name' => $identity->name]);
        $request->attributes->set('socialProfile', $profile);
        view()->share('socialProfile', $profile);

        return $next($request);
    }
}
