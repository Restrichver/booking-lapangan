<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class MobileAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('email', $payload['email'])
            ->first();

        if (! $user || ! Hash::check($payload['password'], $user->password)) {
            return response()->json([
                'message' => 'Credential salah.',
            ], 401);
        }

        if (! $this->userIsActive($user)) {
            return response()->json([
                'message' => 'User tidak aktif.',
            ], 403);
        }

        return $this->loginSuccessResponse($user);
    }

    public function googleLogin(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        $tokenPayload = $this->verifyGoogleIdToken($payload['id_token']);

        if (! $tokenPayload) {
            return response()->json([
                'message' => 'Token Google tidak valid.',
            ], 401);
        }

        $email = data_get($tokenPayload, 'email');

        if (! filled($email)) {
            return response()->json([
                'message' => 'Token Google tidak valid.',
            ], 401);
        }

        $user = User::query()
            ->where('email', $email)
            ->first();

        if (! $user) {
            return response()->json([
                'message' => 'Akun belum terdaftar. Silakan daftar melalui website.',
            ], 403);
        }

        return $this->loginSuccessResponse($user);
    }

    private function loginSuccessResponse(User $user): JsonResponse
    {
        return response()->json([
            'message' => 'Login success',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    private function userIsActive(User $user): bool
    {
        if (
            Schema::hasColumn('users', 'is_active')
            && in_array($user->is_active, [false, 0, '0'], true)
        ) {
            return false;
        }

        if (! Schema::hasColumn('users', 'status')) {
            return true;
        }

        $inactiveStatuses = ['inactive', 'disabled', 'blocked', 'suspended'];

        return ! in_array(strtolower((string) $user->status), $inactiveStatuses, true);
    }

    private function verifyGoogleIdToken(string $idToken): ?array
    {
        try {
            $response = Http::acceptJson()
                ->timeout(5)
                ->get('https://oauth2.googleapis.com/tokeninfo', [
                    'id_token' => $idToken,
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            return null;
        }

        $clientId = (string) config('services.google.mobile_client_id');
        $audience = (string) data_get($payload, 'aud');

        if (filled($clientId) && $audience !== $clientId) {
            return null;
        }

        $emailVerified = data_get($payload, 'email_verified');

        if (! in_array($emailVerified, [true, 'true', 1, '1'], true)) {
            return null;
        }

        return $payload;
    }
}
