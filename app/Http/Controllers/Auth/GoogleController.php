<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CommunityService;
use App\Services\MemberAccountService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(MemberAccountService $memberAccounts, CommunityService $communityService)
    {
        $googleUser = Socialite::driver('google')->user();
        $email = $googleUser->getEmail();

        abort_unless($email, 422, 'Google tidak mengembalikan alamat email.');

        $user = User::query()->where('google_id', $googleUser->getId())->first();

        if (! $user) {
            $user = User::query()->where('email', $email)->first();

            if ($user) {
                $user->update(['google_id' => $googleUser->getId()]);
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?: $email,
                    'email' => $email,
                    'google_id' => $googleUser->getId(),
                    'password' => Hash::make(Str::random(48)),
                    'email_verified_at' => now(),
                ]);
            }
        }

        $memberAccounts->ensureFor($user);

        Auth::login($user, true);
        request()->session()->regenerate();

        $communityService->syncUser($user);

        return redirect()->route('member.dashboard');
    }
}
