<?php

namespace Tests\Feature\Member;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CommunityControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_syncs_user_before_loading_community_detail(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7' => Http::response([
                'community' => ['id' => 7, 'name' => 'Futsal', 'is_member' => false],
            ]),
            'community.test/api/communities/7/posts' => Http::response(['posts' => []]),
            'community.test/api/communities/7/members' => Http::response(['members' => []]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('member.communities.show', 7))
            ->assertOk();

        $urls = Http::recorded()
            ->map(fn (array $record) => $record[0]->url())
            ->all();

        $this->assertSame([
            'http://community.test/api/internal/sync-user',
            'http://community.test/api/communities/7',
            'http://community.test/api/communities/7/posts',
            'http://community.test/api/communities/7/members',
        ], $urls);
    }

    public function test_member_can_create_community(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities' => Http::response([
                'message' => 'community created',
                'community' => ['id' => 99],
            ]),
        ]);

        $user = User::factory()->create(['id' => 12]);
        $imagePath = tempnam(sys_get_temp_dir(), 'cover-image');
        file_put_contents(
            $imagePath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='),
        );
        $coverImage = new UploadedFile($imagePath, 'cover.png', 'image/png', null, true);

        $this->actingAs($user)
            ->post(route('member.communities.store'), [
                'name' => 'Komunitas Futsal Malam',
                'description' => 'Tempat cari partner main futsal malam.',
                'cover_image' => $coverImage,
            ])
            ->assertRedirect(route('member.communities.show', 99))
            ->assertSessionHas('success', 'community created');

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'http://community.test/api/communities'
                && $request->hasHeader('X-MAIN-USER-ID', '12')
                && $request->isMultipart()
                && $request->hasFile('cover_image', filename: 'cover.png')
                && collect($request->data())->contains(fn (array $part) => ($part['name'] ?? null) === 'name'
                    && ($part['contents'] ?? null) === 'Komunitas Futsal Malam')
                && collect($request->data())->contains(fn (array $part) => ($part['name'] ?? null) === 'description'
                    && ($part['contents'] ?? null) === 'Tempat cari partner main futsal malam.');
        });
    }

    public function test_show_uses_active_members_endpoint_status(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7' => Http::response([
                'community' => ['id' => 7, 'name' => 'Futsal'],
            ]),
            'community.test/api/communities/7/posts' => Http::response(['posts' => []]),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12, 'status' => 'active']],
            ]),
        ]);

        $user = User::factory()->create(['id' => 12]);

        $this->actingAs($user)
            ->get(route('member.communities.show', 7))
            ->assertOk()
            ->assertSee('Leave Community')
            ->assertSee('Buat Diskusi');

        $urls = Http::recorded()
            ->map(fn (array $record) => $record[0]->url())
            ->all();

        $this->assertSame([
            'http://community.test/api/internal/sync-user',
            'http://community.test/api/communities/7',
            'http://community.test/api/communities/7/posts',
            'http://community.test/api/communities/7/members',
        ], $urls);
    }

    public function test_show_treats_missing_member_status_as_not_joined(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7' => Http::response([
                'community' => ['id' => 7, 'name' => 'Futsal'],
            ]),
            'community.test/api/communities/7/posts' => Http::response(['posts' => []]),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12]],
            ]),
        ]);

        $user = User::factory()->create(['id' => 12]);

        $this->actingAs($user)
            ->get(route('member.communities.show', 7))
            ->assertOk()
            ->assertSee('Join Community')
            ->assertDontSee('Leave Community')
            ->assertDontSee('Buat Diskusi');
    }

    public function test_store_post_sends_body_payload(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12, 'status' => 'active']],
            ]),
            'community.test/api/communities/7/posts' => Http::response(['message' => 'created']),
        ]);

        $user = User::factory()->create(['id' => 12]);

        $this->actingAs($user)
            ->from(route('member.communities.show', 7))
            ->post(route('member.communities.posts.store', 7), [
                'title' => 'Latihan',
                'body' => 'Main bareng sore ini.',
            ])
            ->assertRedirect(route('member.communities.show', 7))
            ->assertSessionHas('success', 'created');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/communities/7/posts'
            && $request->isMultipart()
            && collect($request->data())->contains(fn (array $part) => ($part['name'] ?? null) === 'body'
                && ($part['contents'] ?? null) === "Judul: Latihan\n\nIsi: Main bareng sore ini.")
            && ! collect($request->data())->contains(fn (array $part) => ($part['name'] ?? null) === 'title')
            && ! collect($request->data())->contains(fn (array $part) => ($part['name'] ?? null) === 'content'));
    }

    public function test_show_treats_inactive_member_as_not_joined(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7' => Http::response([
                'community' => ['id' => 7, 'name' => 'Futsal'],
            ]),
            'community.test/api/communities/7/posts' => Http::response(['posts' => []]),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12, 'status' => 'left']],
            ]),
        ]);

        $user = User::factory()->create(['id' => 12]);

        $this->actingAs($user)
            ->get(route('member.communities.show', 7))
            ->assertOk()
            ->assertSee('Join Community')
            ->assertDontSee('Leave Community')
            ->assertDontSee('Buat Diskusi');
    }

    public function test_show_loads_post_comments_and_renders_media(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7' => Http::response([
                'community' => ['id' => 7, 'name' => 'Futsal'],
            ]),
            'community.test/api/communities/7/posts' => Http::response([
                'posts' => [[
                    'id' => 44,
                    'body' => 'Latihan malam ini.',
                    'user' => ['name' => 'Raka'],
                    'media' => [
                        ['file_url' => 'http://community.test/storage/posts/a.jpg'],
                        ['file_path' => 'posts/b.jpg'],
                    ],
                ]],
            ]),
            'community.test/api/posts/44/comments' => Http::response([
                'comments' => [[
                    'id' => 55,
                    'body' => 'Ikut.',
                    'user' => ['name' => 'Dina'],
                    'replies' => [[
                        'id' => 56,
                        'body' => 'Gas.',
                        'user' => ['name' => 'Raka'],
                    ]],
                ]],
            ]),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12, 'status' => 'active']],
            ]),
        ]);

        $user = User::factory()->create(['id' => 12]);

        $this->actingAs($user)
            ->get(route('member.communities.show', 7))
            ->assertOk()
            ->assertSee('Latihan malam ini.')
            ->assertSee('http://community.test/storage/posts/a.jpg')
            ->assertSee('http://community.test/storage/posts/b.jpg')
            ->assertSee('Dina')
            ->assertSee('Ikut.')
            ->assertSee('Lihat Balasan (1)')
            ->assertSee('Gas.');

        $urls = Http::recorded()
            ->map(fn (array $record) => $record[0]->url())
            ->all();

        $this->assertContains('http://community.test/api/posts/44/comments', $urls);
    }

    public function test_store_comment_sends_body_payload(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12, 'status' => 'active']],
            ]),
            'community.test/api/posts/44/comments' => Http::response(['message' => 'commented']),
        ]);

        $user = User::factory()->create(['id' => 12]);

        $this->actingAs($user)
            ->from(route('member.communities.show', 7))
            ->post(route('member.community-posts.comments.store', 44), [
                'community_id' => 7,
                'body' => 'Ikut main.',
            ])
            ->assertRedirect(route('member.communities.show', 7))
            ->assertSessionHas('success', 'commented');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/posts/44/comments'
            && $request['body'] === 'Ikut main.'
            && ! array_key_exists('content', $request->data()));
    }

    public function test_store_reply_sends_body_payload(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12, 'status' => 'active']],
            ]),
            'community.test/api/comments/55/reply' => Http::response(['message' => 'replied']),
        ]);

        $user = User::factory()->create(['id' => 12]);

        $this->actingAs($user)
            ->from(route('member.communities.show', 7))
            ->post(route('member.community-comments.reply', 55), [
                'community_id' => 7,
                'body' => 'Setuju.',
            ])
            ->assertRedirect(route('member.communities.show', 7))
            ->assertSessionHas('success', 'replied');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request->url() === 'http://community.test/api/comments/55/reply'
            && $request['body'] === 'Setuju.'
            && ! array_key_exists('content', $request->data())
            && ! array_key_exists('message', $request->data()));
    }

    public function test_store_post_can_send_images_as_multipart(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7/members' => Http::response([
                'members' => [['main_user_id' => 12, 'status' => 'active']],
            ]),
            'community.test/api/communities/7/posts' => Http::response(['message' => 'created']),
        ]);

        $user = User::factory()->create(['id' => 12]);
        $imagePath = tempnam(sys_get_temp_dir(), 'post-image');
        file_put_contents(
            $imagePath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='),
        );
        $image = new UploadedFile($imagePath, 'post.png', 'image/png', null, true);

        $this->actingAs($user)
            ->from(route('member.communities.show', 7))
            ->post(route('member.communities.posts.store', 7), [
                'body' => 'Ada foto lapangan.',
                'images' => [$image],
            ])
            ->assertRedirect(route('member.communities.show', 7))
            ->assertSessionHas('success', 'created');

        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'http://community.test/api/communities/7/posts'
                && $request->hasFile('images[]', filename: 'post.png')
                && collect($request->data())->contains(fn (array $part) => ($part['name'] ?? null) === 'body'
                    && ($part['contents'] ?? null) === 'Ada foto lapangan.');
        });
    }

    public function test_join_syncs_user_before_calling_join_endpoint(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7/join' => Http::response(['message' => 'joined']),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('member.communities.show', 7))
            ->post(route('member.communities.join', 7))
            ->assertRedirect(route('member.communities.show', 7))
            ->assertSessionHas('success', 'joined');

        $urls = Http::recorded()
            ->map(fn (array $record) => $record[0]->url())
            ->all();

        $this->assertSame([
            'http://community.test/api/internal/sync-user',
            'http://community.test/api/communities/7/join',
        ], $urls);
    }

    public function test_leave_redirects_to_detail_so_membership_is_refetched(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'synced']),
            'community.test/api/communities/7/leave' => Http::response(['message' => 'left']),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('member.communities.index'))
            ->post(route('member.communities.leave', 7))
            ->assertRedirect(route('member.communities.show', 7))
            ->assertSessionHas('success', 'left');
    }

    public function test_join_stops_when_sync_fails(): void
    {
        config([
            'services.community.base_url' => 'http://community.test',
            'services.community.internal_api_key' => 'secret-key',
        ]);

        Http::fake([
            'community.test/api/internal/sync-user' => Http::response(['message' => 'sync failed'], 500),
            'community.test/*' => Http::response(['message' => 'should not be called']),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('member.communities.show', 7))
            ->post(route('member.communities.join', 7))
            ->assertRedirect(route('member.communities.show', 7))
            ->assertSessionHas('error');

        $urls = Http::recorded()
            ->map(fn (array $record) => $record[0]->url())
            ->all();

        $this->assertSame([
            'http://community.test/api/internal/sync-user',
        ], $urls);
    }
}
