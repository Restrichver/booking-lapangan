<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CommunityService
{
    public function syncUser(User $user): bool
    {
        if (! $this->isConfigured()) {
            Log::warning('Community service user sync skipped because service is not configured.', [
                'user_id' => $user->id,
            ]);

            return false;
        }

        $payload = $this->syncPayload($user);

        if (config('app.debug')) {
            Log::debug('Community service user sync payload prepared.', [
                'user_id' => $user->id,
            ]);
        }

        try {
            $response = $this->internalRequest($user)->post('/api/internal/sync-user', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Community service user sync failed.', [
                'user_id' => $user->id,
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        if ($response->failed()) {
            Log::warning('Community service user sync returned an error.', [
                'user_id' => $user->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        }

        return true;
    }

    private function syncPayload(User $user): array
    {
        return [
            'main_user_id' => $user->id,
            'main_member_id' => $this->mainMemberId($user),
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $this->avatar($user),
            'role' => $this->role($user),
            'is_active' => true,
        ];
    }

    private function mainMemberId(User $user): ?int
    {
        $member = $this->member($user);

        return $member?->id;
    }

    private function avatar(User $user): ?string
    {
        $avatar = $user->avatar
            ?? $user->profile_photo_url
            ?? $user->profile_photo
            ?? $this->member($user)?->profile_photo
            ?? null;

        return filled($avatar) ? (string) $avatar : null;
    }

    private function role(User $user): string
    {
        try {
            if (method_exists($user, 'getRoleNames')) {
                $role = $user->getRoleNames()->first();

                if (filled($role)) {
                    return (string) $role;
                }
            }

            if ($user->relationLoaded('roles')) {
                $role = $user->getRelation('roles')->first()?->name;

                if (filled($role)) {
                    return (string) $role;
                }
            }
        } catch (\Throwable $exception) {
            Log::warning('Community service user sync role lookup failed.', [
                'user_id' => $user->id,
                'message' => $exception->getMessage(),
            ]);
        }

        return 'member';
    }

    private function member(User $user): mixed
    {
        try {
            if ($user->relationLoaded('member')) {
                return $user->getRelation('member');
            }

            if ($user->exists && method_exists($user, 'member')) {
                return $user->member()->first();
            }
        } catch (\Throwable $exception) {
            Log::warning('Community service user sync member lookup failed.', [
                'user_id' => $user->id,
                'message' => $exception->getMessage(),
            ]);
        }

        return null;
    }

    public function communities(User $user): array
    {
        return $this->get('/api/communities', $user);
    }

    public function createCommunity(User $user, array $payload): array
    {
        $coverImage = $payload['cover_image'] ?? null;
        unset($payload['cover_image']);

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dikonfigurasi.',
            ];
        }

        $request = $this->request($user)->asMultipart();

        if ($coverImage instanceof UploadedFile) {
            $request = $request->attach(
                'cover_image',
                fopen($coverImage->getRealPath(), 'r'),
                $coverImage->getClientOriginalName(),
            );
        }

        try {
            $response = $request->post('/api/communities', $payload);
        } catch (ConnectionException $exception) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dapat dihubungi.',
            ];
        }

        return $this->resultFrom($response);
    }

    public function community(User $user, int|string $community): array
    {
        return $this->get("/api/communities/{$community}", $user);
    }

    public function updateCommunity(User $user, int|string $community, array $payload): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dikonfigurasi.',
            ];
        }

        try {
            $response = $this->request($user)->put("/api/communities/{$community}", $payload);

            if ($response->status() === 405) {
                $response = $this->request($user)->patch("/api/communities/{$community}", $payload);
            }
        } catch (ConnectionException $exception) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dapat dihubungi.',
            ];
        }

        return $this->resultFrom($response);
    }

    public function deleteCommunity(User $user, int|string $community): array
    {
        return $this->sendWithoutBody('delete', "/api/communities/{$community}", $user);
    }

    public function posts(User $user, int|string $community): array
    {
        return $this->get("/api/communities/{$community}/posts", $user);
    }

    public function comments(User $user, int|string $post): array
    {
        return $this->get("/api/posts/{$post}/comments", $user);
    }

    public function members(User $user, int|string $community): array
    {
        return $this->get("/api/communities/{$community}/members", $user);
    }

    public function joinRequests(User $user, int|string $community): array
    {
        return $this->get("/api/communities/{$community}/join-requests", $user);
    }

    public function approveMember(User $user, int|string $community, int|string $member): array
    {
        return $this->sendWithoutBody('post', "/api/communities/{$community}/members/{$member}/approve", $user);
    }

    public function rejectMember(User $user, int|string $community, int|string $member): array
    {
        return $this->sendWithoutBody('post', "/api/communities/{$community}/members/{$member}/reject", $user);
    }

    public function joinCommunity(User $user, int|string $community): array
    {
        return $this->sendWithoutBody('post', "/api/communities/{$community}/join", $user);
    }

    public function leaveCommunity(User $user, int|string $community): array
    {
        return $this->sendWithoutBody('post', "/api/communities/{$community}/leave", $user);
    }

    public function createPost(User $user, int|string $community, array $payload): array
    {
        $images = $payload['images'] ?? [];
        unset($payload['images']);

        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dikonfigurasi.',
            ];
        }

        $request = $this->request($user)->asMultipart();

        foreach ($images as $image) {
            if (! $image instanceof UploadedFile) {
                continue;
            }

            $request = $request->attach(
                'images[]',
                fopen($image->getRealPath(), 'r'),
                $image->getClientOriginalName(),
            );
        }

        try {
            $response = $request->post("/api/communities/{$community}/posts", $payload);
        } catch (ConnectionException $exception) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dapat dihubungi.',
            ];
        }

        return $this->resultFrom($response);
    }

    public function likePost(User $user, int|string $post): array
    {
        return $this->send('post', "/api/posts/{$post}/like", $user);
    }

    public function unlikePost(User $user, int|string $post): array
    {
        return $this->send('delete', "/api/posts/{$post}/like", $user);
    }

    public function createComment(User $user, int|string $post, array $payload): array
    {
        return $this->send('post', "/api/posts/{$post}/comments", $user, $payload);
    }

    public function replyComment(User $user, int|string $comment, array $payload): array
    {
        return $this->send('post', "/api/comments/{$comment}/reply", $user, $payload);
    }

    private function get(string $path, User $user): array
    {
        return $this->send('get', $path, $user);
    }

    private function send(string $method, string $path, User $user, array $payload = []): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dikonfigurasi.',
            ];
        }

        try {
            $response = $this->request($user)->{$method}($path, $payload);
        } catch (ConnectionException $exception) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dapat dihubungi.',
            ];
        }

        return $this->resultFrom($response);
    }

    private function sendWithoutBody(string $method, string $path, User $user): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dikonfigurasi.',
            ];
        }

        try {
            $response = $this->request($user)->send(strtoupper($method), $path);
        } catch (ConnectionException $exception) {
            return [
                'ok' => false,
                'status' => null,
                'data' => [],
                'message' => 'Community service belum dapat dihubungi.',
            ];
        }

        return $this->resultFrom($response);
    }

    private function resultFrom(Response $response): array
    {
        $data = $response->json() ?? [];

        return [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'data' => $data,
            'message' => $response->successful()
                ? data_get($data, 'message')
                : data_get($data, 'message', 'Community service mengembalikan status '.$response->status().'.'),
        ];
    }

    private function request(?User $user = null): PendingRequest
    {
        $headers = [];

        if ($user) {
            $headers['X-MAIN-USER-ID'] = (string) $user->id;
        }

        return Http::baseUrl(rtrim((string) config('services.community.base_url'), '/'))
            ->acceptJson()
            ->timeout((int) config('services.community.timeout', 5))
            ->withHeaders($headers);
    }

    private function internalRequest(?User $user = null): PendingRequest
    {
        return $this->request($user)->withHeader(
            'X-INTERNAL-API-KEY',
            (string) config('services.community.internal_api_key'),
        );
    }

    private function isConfigured(): bool
    {
        return filled(config('services.community.base_url'))
            && filled(config('services.community.internal_api_key'));
    }
}
