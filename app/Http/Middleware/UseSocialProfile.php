<?php

namespace App\Http\Middleware;

use Anyam\Sdk\AnyamManager;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class UseSocialProfile
{
    public function __construct(private readonly AnyamManager $anyam) {}

    public function handle(Request $request, Closure $next): Response
    {
        $identity = $this->anyam->user();
        abort_if($identity === null || $identity->status !== 'active', 403, 'An active Anyam account is required.');
        abort_if(
            mb_strlen($identity->id) > 64
            || ! filter_var($identity->email, FILTER_VALIDATE_EMAIL)
            || strlen($identity->email) > 255
            || trim($identity->name) === ''
            || mb_strlen($identity->name) > 255,
            422,
            'Your Anyam account must have a valid ID, name and email address.',
        );

        $user = User::where('anyam_id', $identity->id)->first();

        if ($user === null) {
            abort_if(
                User::where('email', $identity->email)->exists(),
                409,
                'This email belongs to an existing social account. Contact an administrator to link it.',
            );

            $user = User::firstOrCreate(['anyam_id' => $identity->id], [
                'name' => $identity->name,
                'email' => $identity->email,
                'password' => Str::random(64),
            ]);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
