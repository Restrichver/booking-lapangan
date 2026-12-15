<?php

namespace App\Http\Middleware;

use App\Services\MemberAccountService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class EnsureMemberProfile
{
    public function __construct(private readonly MemberAccountService $memberAccounts)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        try {
            $this->memberAccounts->ensureFor($user);
        } catch (ValidationException $exception) {
            abort(403, 'Akun ini belum dapat dihubungkan dengan data member. Hubungi administrator.');
        }

        return $next($request);
    }
}
