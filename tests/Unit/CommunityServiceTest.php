<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\CommunityService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CommunityServiceTest extends TestCase
{
    public function test_it_sends_main_user_header_to_community_endpoints(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/communities' => Http::response(['data' => []]),
        ]);

        $user = new User([
            'name' => 'Member',
            'email' => 'member@example.com',
        ]);
        $user->id = 12;

        app(CommunityService::class)->communities($user);

        Http::assertSent(function ($request) {
            return $request->url() === 'http://community.test/api/communities'
                && $request->hasHeader('X-MAIN-USER-ID', '12')
                && ! $request->hasHeader('X-INTERNAL-API-KEY');
        });
    }

    public function test_it_syncs_user_to_community_service(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['ok' => true]),
        ]);

        $user = new User([
            'name' => 'Member',
            'email' => 'member@example.com',
        ]);
        $user->id = 12;

        $synced = app(CommunityService::class)->syncUser($user);

        $this->assertTrue($synced);

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'http://community.test/api/internal/sync-user'
                && $request->hasHeader('X-INTERNAL-API-KEY', 'secret-key')
                && $request['main_user_id'] === 12
                && array_key_exists('main_member_id', $request->data())
                && $request['name'] === 'Member'
                && $request['email'] === 'member@example.com'
                && array_key_exists('avatar', $request->data())
                && $request['role'] === 'member'
                && $request['is_active'] === true;
        });
    }

    public function test_it_sends_interactive_community_requests(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/*' => Http::response(['message' => 'ok']),
        ]);

        $user = new User([
            'name' => 'Member',
            'email' => 'member@example.com',
        ]);
        $user->id = 12;

        $service = app(CommunityService::class);

        $service->joinCommunity($user, 7);
        $service->leaveCommunity($user, 7);
        $service->createPost($user, 7, ['body' => 'Main bareng sore ini.']);
        $service->likePost($user, 44);
        $service->unlikePost($user, 44);
        $service->createComment($user, 44, ['body' => 'Ikut.']);
        $service->replyComment($user, 55, ['body' => 'Setuju.']);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/communities/7/join'
            && $request->body() === '');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/communities/7/leave'
            && $request->body() === '');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/communities/7/posts'
            && $request->isMultipart()
            && collect($request->data())->contains(fn (array $part) => ($part['name'] ?? null) === 'body'
                && ($part['contents'] ?? null) === 'Main bareng sore ini.'));

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/posts/44/like');

        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && $request->url() === 'http://community.test/api/posts/44/like');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/posts/44/comments'
            && $request['body'] === 'Ikut.'
            && ! array_key_exists('content', $request->data()));

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/comments/55/reply'
            && $request['body'] === 'Setuju.');
    }
}
