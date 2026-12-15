<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\CommunityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CommunityController extends Controller
{
    public function index(Request $request, CommunityService $communityService): View
    {
        $user = $request->user();

        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return view('member.community.index', [
                'communities' => [],
                'error' => $syncError,
            ]);
        }

        $result = $communityService->communities($user);
        $communities = $this->collectionFrom($result['data'], 'communities');

        return view('member.community.index', [
            'communities' => array_map(
                fn (array $community) => $this->withCoverImageUrl($this->withMembershipStatus($community, $user, $communityService)),
                $communities,
            ),
            'error' => $result['ok'] ? null : $result['message'],
        ]);
    }

    public function create(): View
    {
        return view('member.community.create');
    }

    public function store(Request $request, CommunityService $communityService): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->withInput()->with('error', $syncError);
        }

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'visibility' => ['required', 'in:public,private'],
            'cover_image' => ['nullable', 'image', 'max:5120'],
        ]);

        $payload['cover_image'] = $request->file('cover_image');

        $result = $communityService->createCommunity($request->user(), $payload);

        if (! $result['ok']) {
            return back()
                ->withInput()
                ->with('error', $result['message'] ?: 'Komunitas gagal dibuat.');
        }

        $communityId = $this->createdCommunityId($result['data']);

        if ($communityId) {
            return redirect()
                ->route('member.communities.show', $communityId)
                ->with('success', $result['message'] ?: 'Komunitas berhasil dibuat.');
        }

        return redirect()
            ->route('member.communities.index')
            ->with('success', $result['message'] ?: 'Komunitas berhasil dibuat.');
    }

    public function show(Request $request, CommunityService $communityService, int|string $community): View
    {
        $user = $request->user();

        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return view('member.community.show', [
                'communityId' => $community,
                'community' => [],
                'posts' => [],
                'isMember' => false,
                'isPendingMember' => false,
                'membershipStatus' => null,
                'canManageCommunity' => false,
                'members' => [],
                'joinRequests' => [],
                'error' => $syncError,
                'postsError' => null,
            ]);
        }

        $communityResult = $communityService->community($user, $community);
        $postsResult = $communityService->posts($user, $community);
        $membersResult = $communityService->members($user, $community);
        $communityData = $this->itemFrom($communityResult['data'], 'community');
        $members = $membersResult['ok']
            ? $this->collectionFrom($membersResult['data'], 'members')
            : [];
        $posts = $this->postsWithDiscussionData(
            $this->collectionFrom($postsResult['data'], 'posts'),
            $user,
            $communityService,
        );
        $membership = $this->membershipDetailsFromMembers($members, $user, $community);
        $canManageCommunity = $this->userIsGlobalAdmin($user) || $membership['can_manage'];
        $joinRequests = [];

        if ($canManageCommunity) {
            $joinRequestsResult = $communityService->joinRequests($user, $community);
            $joinRequests = $joinRequestsResult['ok']
                ? $this->joinRequestsFrom($joinRequestsResult['data'])
                : [];
        }

        return view('member.community.show', [
            'communityId' => $community,
            'community' => $this->withCoverImageUrl($communityData),
            'posts' => $posts,
            'isMember' => $membership['is_member'],
            'isPendingMember' => $membership['is_pending'],
            'membershipStatus' => $membership['status'],
            'canManageCommunity' => $canManageCommunity,
            'members' => $members,
            'joinRequests' => $joinRequests,
            'error' => $communityResult['ok'] ? null : $communityResult['message'],
            'postsError' => $postsResult['ok'] ? null : $postsResult['message'],
        ]);
    }

    public function edit(Request $request, CommunityService $communityService, int|string $community): View|RedirectResponse
    {
        $user = $request->user();

        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return redirect()
                ->route('member.communities.show', $community)
                ->with('error', $syncError);
        }

        if (! $this->userCanManageCommunity($communityService, $user, $community)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah komunitas ini.');
        }

        $communityResult = $communityService->community($user, $community);

        return view('member.community.edit', [
            'communityId' => $community,
            'community' => $this->withCoverImageUrl($this->itemFrom($communityResult['data'], 'community')),
            'error' => $communityResult['ok'] ? null : $communityResult['message'],
        ]);
    }

    public function update(Request $request, CommunityService $communityService, int|string $community): RedirectResponse
    {
        $user = $request->user();

        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->withInput()->with('error', $syncError);
        }

        if (! $this->userCanManageCommunity($communityService, $user, $community)) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah komunitas ini.');
        }

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'visibility' => ['required', 'in:public,private'],
        ]);

        $result = $communityService->updateCommunity($user, $community, $payload);

        if (! $result['ok']) {
            return back()
                ->withInput()
                ->with('error', $result['message'] ?: 'Komunitas gagal diperbarui.');
        }

        return redirect()
            ->route('member.communities.show', $community)
            ->with('success', $result['message'] ?: 'Komunitas berhasil diperbarui.');
    }

    public function destroy(Request $request, CommunityService $communityService, int|string $community): RedirectResponse
    {
        $user = $request->user();

        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return redirect()
                ->route('member.communities.show', $community)
                ->with('error', $syncError);
        }

        if (! $this->userCanManageCommunity($communityService, $user, $community)) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus komunitas ini.');
        }

        $result = $communityService->deleteCommunity($user, $community);

        if (! $result['ok']) {
            return redirect()
                ->route('member.communities.show', $community)
                ->with('error', $result['message'] ?: 'Komunitas gagal dihapus.');
        }

        return redirect()
            ->route('member.communities.index')
            ->with('success', $result['message'] ?: 'Komunitas berhasil dihapus.');
    }

    public function approveMember(
        Request $request,
        CommunityService $communityService,
        int|string $community,
        int|string $member,
    ): RedirectResponse {
        $user = $request->user();

        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->with('error', $syncError);
        }

        if (! $this->userCanManageCommunity($communityService, $user, $community)) {
            abort(403, 'Anda tidak memiliki akses untuk menyetujui member komunitas ini.');
        }

        $result = $communityService->approveMember($user, $community, $member);

        return $this->backWithResult($result, 'Permintaan bergabung disetujui.');
    }

    public function rejectMember(
        Request $request,
        CommunityService $communityService,
        int|string $community,
        int|string $member,
    ): RedirectResponse {
        $user = $request->user();

        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->with('error', $syncError);
        }

        if (! $this->userCanManageCommunity($communityService, $user, $community)) {
            abort(403, 'Anda tidak memiliki akses untuk menolak member komunitas ini.');
        }

        $result = $communityService->rejectMember($user, $community, $member);

        return $this->backWithResult($result, 'Permintaan bergabung ditolak.');
    }

    public function join(Request $request, CommunityService $communityService, int|string $community): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return redirect()
                ->route('member.communities.show', $community)
                ->with('error', $syncError);
        }

        $result = $communityService->joinCommunity($request->user(), $community);

        return $this->communityActionResult($result, $community, 'Berhasil join community.');
    }

    public function leave(Request $request, CommunityService $communityService, int|string $community): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return redirect()
                ->route('member.communities.show', $community)
                ->with('error', $syncError);
        }

        $result = $communityService->leaveCommunity($request->user(), $community);

        return $this->communityActionResult($result, $community, 'Berhasil leave community.');
    }

    public function storePost(Request $request, CommunityService $communityService, int|string $community): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->withInput()->with('error', $syncError);
        }

        if (! $this->userIsCommunityMember($request, $communityService, $community)) {
            return back()
                ->withInput()
                ->with('error', 'Join community terlebih dahulu untuk membuat postingan.');
        }

        $payload = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'images' => ['nullable', 'array', 'max:5'],
            'images.*' => ['image', 'max:5120'],
        ]);

        $payload['body'] = $this->postBody($payload['body'], $payload['title'] ?? null);
        $payload['images'] = $request->file('images', []);
        unset($payload['title']);

        $result = $communityService->createPost($request->user(), $community, $payload);

        return $this->backWithResult($result, 'Postingan berhasil dibuat.');
    }

    public function likePost(Request $request, CommunityService $communityService, int|string $post): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->with('error', $syncError);
        }

        $result = $communityService->likePost($request->user(), $post);

        return $this->backWithResult($result, 'Postingan disukai.');
    }

    public function unlikePost(Request $request, CommunityService $communityService, int|string $post): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->with('error', $syncError);
        }

        $result = $communityService->unlikePost($request->user(), $post);

        return $this->backWithResult($result, 'Like dibatalkan.');
    }

    public function storeComment(Request $request, CommunityService $communityService, int|string $post): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->withInput()->with('error', $syncError);
        }

        $payload = $request->validate([
            'community_id' => ['required'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        if (! $this->userIsCommunityMember($request, $communityService, $payload['community_id'])) {
            return back()
                ->withInput()
                ->with('error', 'Join community terlebih dahulu untuk memberi komentar.');
        }

        unset($payload['community_id']);

        $result = $communityService->createComment($request->user(), $post, $payload);

        return $this->backWithResult($result, 'Komentar berhasil dikirim.');
    }

    public function storeReply(Request $request, CommunityService $communityService, int|string $comment): RedirectResponse
    {
        if ($syncError = $this->syncCommunityUser($request, $communityService)) {
            return back()->withInput()->with('error', $syncError);
        }

        $payload = $request->validate([
            'community_id' => ['required'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        if (! $this->userIsCommunityMember($request, $communityService, $payload['community_id'])) {
            return back()
                ->withInput()
                ->with('error', 'Join community terlebih dahulu untuk membalas komentar.');
        }

        unset($payload['community_id']);

        $result = $communityService->replyComment($request->user(), $comment, $payload);

        return $this->backWithResult($result, 'Balasan berhasil dikirim.');
    }

    private function syncCommunityUser(Request $request, CommunityService $communityService): ?string
    {
        if ($communityService->syncUser($request->user())) {
            return null;
        }

        return 'User community belum dapat disinkronkan. Coba refresh halaman atau login ulang.';
    }

    private function userIsCommunityMember(
        Request $request,
        CommunityService $communityService,
        int|string $community,
    ): bool {
        return $this->membershipStatus($communityService, $request->user(), $community);
    }

    private function backWithResult(array $result, string $successMessage): RedirectResponse
    {
        if ($result['ok']) {
            return back()->with('success', $result['message'] ?: $successMessage);
        }

        return back()
            ->withInput()
            ->with('error', $result['message'] ?: 'Aksi community gagal diproses.');
    }

    private function communityActionResult(
        array $result,
        int|string $community,
        string $successMessage,
    ): RedirectResponse {
        $redirect = redirect()->route('member.communities.show', $community);

        if ($result['ok']) {
            return $redirect->with('success', $result['message'] ?: $successMessage);
        }

        return $redirect->with('error', $result['message'] ?: 'Aksi community gagal diproses.');
    }

    private function withMembershipStatus(
        array $community,
        mixed $user,
        CommunityService $communityService,
    ): array {
        $membership = $this->membershipDetails($communityService, $user, data_get($community, 'id'));

        $community['is_member'] = $membership['is_member'];
        $community['is_pending_member'] = $membership['is_pending'];
        $community['membership_status'] = $membership['status'];

        return $community;
    }

    private function membershipStatus(
        CommunityService $communityService,
        mixed $user,
        int|string|null $communityId,
    ): bool {
        if (! $communityId) {
            return false;
        }

        return $this->membershipStatusFromMembersEndpoint($communityService, $user, $communityId);
    }

    private function membershipDetails(
        CommunityService $communityService,
        mixed $user,
        int|string|null $communityId,
    ): array {
        if (! $communityId) {
            return $this->emptyMembershipDetails();
        }

        $result = $communityService->members($user, $communityId);

        if (! $result['ok']) {
            $this->logMembershipCheck($user, $communityId, null, false);

            return $this->emptyMembershipDetails();
        }

        return $this->membershipDetailsFromMembers(
            $this->collectionFrom($result['data'], 'members'),
            $user,
            $communityId,
        );
    }

    private function membershipDetailsFromMembers(array $members, mixed $user, int|string $communityId): array
    {
        $matchedMember = $this->matchingMember($members, $user);

        if (! $matchedMember) {
            $this->logMembershipCheck($user, $communityId, null, false);

            return $this->emptyMembershipDetails();
        }

        $status = $this->memberStatus($matchedMember);
        $isMember = $status === 'active';
        $isPending = $status === 'pending';
        $role = $this->memberRole($matchedMember);

        $this->logMembershipCheck($user, $communityId, $matchedMember, $isMember);

        return [
            'is_member' => $isMember,
            'is_pending' => $isPending,
            'can_manage' => $isMember && in_array($role, ['owner', 'admin'], true),
            'role' => $role ?: null,
            'status' => $status,
        ];
    }

    private function emptyMembershipDetails(): array
    {
        return [
            'is_member' => false,
            'is_pending' => false,
            'can_manage' => false,
            'role' => null,
            'status' => null,
        ];
    }

    private function membershipStatusFromMembersEndpoint(
        CommunityService $communityService,
        mixed $user,
        int|string $communityId,
    ): bool {
        $result = $communityService->members($user, $communityId);

        if (! $result['ok']) {
            $this->logMembershipCheck($user, $communityId, null, false);

            return false;
        }

        $member = $this->matchingMember($this->collectionFrom($result['data'], 'members'), $user);

        if ($member) {
            $isMember = $this->memberIsActive($member);
            $this->logMembershipCheck($user, $communityId, $member, $isMember);

            return $isMember;
        }

        $this->logMembershipCheck($user, $communityId, null, false);

        return false;
    }

    private function matchingMember(array $members, mixed $user): ?array
    {
        $mainMemberId = $user->member?->id;

        foreach ($members as $member) {
            if (! is_array($member)) {
                continue;
            }

            $mainUserId = data_get($member, 'main_user_id')
                ?? data_get($member, 'user.main_user_id')
                ?? data_get($member, 'community_user.main_user_id');

            if ((string) $mainUserId === (string) $user->id) {
                return $member;
            }

            $memberUserId = data_get($member, 'user_id')
                ?? data_get($member, 'user.id');

            if ($mainUserId === null && (string) $memberUserId === (string) $user->id) {
                return $member;
            }

            $memberMainMemberId = data_get($member, 'main_member_id')
                ?? data_get($member, 'user.main_member_id')
                ?? data_get($member, 'community_user.main_member_id');

            if ($mainMemberId && (string) $memberMainMemberId === (string) $mainMemberId) {
                return $member;
            }
        }

        return null;
    }

    private function userCanManageCommunity(CommunityService $communityService, mixed $user, int|string $community): bool
    {
        return $this->userIsGlobalAdmin($user)
            || $this->membershipDetails($communityService, $user, $community)['can_manage'];
    }

    private function userIsGlobalAdmin(mixed $user): bool
    {
        if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        return method_exists($user, 'hasRole') && $user->hasRole('admin');
    }

    private function memberIsActive(array $member): bool
    {
        return $this->memberStatus($member) === 'active';
    }

    private function memberStatus(array $member): ?string
    {
        $status = data_get($member, 'status')
            ?? data_get($member, 'pivot.status')
            ?? data_get($member, 'membership.status')
            ?? data_get($member, 'community_user.status');

        if (! filled($status)) {
            return null;
        }

        return strtolower((string) $status);
    }

    private function memberRole(array $member): ?string
    {
        $role = data_get($member, 'role')
            ?? data_get($member, 'pivot.role')
            ?? data_get($member, 'membership.role')
            ?? data_get($member, 'community_user.role');

        return filled($role) ? strtolower((string) $role) : null;
    }

    private function logMembershipCheck(mixed $user, int|string $communityId, ?array $matchedMember, bool $isMember): void
    {
        Log::info('Community membership check result.', [
            'user_id' => $user->id,
            'community_id' => $communityId,
            'matched_member' => $matchedMember,
            'computed_is_member' => $isMember,
        ]);
    }

    private function postBody(string $body, ?string $title): string
    {
        $body = trim($body);
        $title = trim((string) $title);

        if ($title === '') {
            return $body;
        }

        return "Judul: {$title}\n\nIsi: {$body}";
    }

    private function createdCommunityId(array $payload): int|string|null
    {
        return data_get($payload, 'community.id')
            ?? data_get($payload, 'data.community.id')
            ?? data_get($payload, 'data.id')
            ?? data_get($payload, 'id');
    }

    private function postsWithDiscussionData(array $posts, mixed $user, CommunityService $communityService): array
    {
        return array_map(function (array $post) use ($user, $communityService) {
            $postId = data_get($post, 'id');

            $post['media_urls'] = $this->mediaUrls($this->collectionFromMedia($post));

            if (! $postId) {
                $post['comments'] = [];

                return $post;
            }

            $commentsResult = $communityService->comments($user, $postId);
            $post['comments'] = $commentsResult['ok']
                ? $this->collectionFrom($commentsResult['data'], 'comments')
                : [];

            return $post;
        }, $posts);
    }

    private function collectionFromMedia(array $post): array
    {
        $media = data_get($post, 'media', []);

        if (is_array($media) && ! array_is_list($media) && isset($media['data'])) {
            $media = $media['data'];
        }

        return is_array($media) ? $media : [];
    }

    private function mediaUrls(array $mediaItems): array
    {
        return array_values(array_filter(array_map(function (mixed $media) {
            if (! is_array($media)) {
                return null;
            }

            $fileUrl = data_get($media, 'file_url');

            if (filled($fileUrl)) {
                return (string) $fileUrl;
            }

            $filePath = data_get($media, 'file_path');

            if (! filled($filePath)) {
                return null;
            }

            return rtrim((string) config('services.community.base_url'), '/')
                .'/storage/'
                .ltrim((string) $filePath, '/');
        }, $mediaItems)));
    }

    private function withCoverImageUrl(array $community): array
    {
        $community['cover_image_url'] = $this->coverImageUrl($community);

        return $community;
    }

    private function coverImageUrl(array $community): ?string
    {
        $coverImage = data_get($community, 'cover_image')
            ?? data_get($community, 'cover_image_path')
            ?? data_get($community, 'cover.path')
            ?? data_get($community, 'cover_image_url');

        if (! filled($coverImage)) {
            return null;
        }

        $coverImage = (string) $coverImage;

        if (str_starts_with($coverImage, 'http://') || str_starts_with($coverImage, 'https://')) {
            return $coverImage;
        }

        return rtrim((string) config('services.community.base_url'), '/')
            .'/storage/'
            .ltrim($coverImage, '/');
    }

    private function joinRequestsFrom(array $payload): array
    {
        foreach (['join_requests', 'requests', 'members'] as $key) {
            $items = $this->collectionFrom($payload, $key);

            if ($items !== []) {
                return $items;
            }
        }

        return $this->collectionFrom($payload, 'data');
    }

    private function collectionFrom(array $payload, string $key): array
    {
        if (array_is_list($payload)) {
            return $payload;
        }

        $value = data_get($payload, $key, data_get($payload, 'data', []));

        if (is_array($value) && array_key_exists($key, $value)) {
            $value = $value[$key];
        }

        return is_array($value) ? $value : [];
    }

    private function itemFrom(array $payload, string $key): array
    {
        $value = data_get($payload, $key, data_get($payload, 'data', $payload));

        return is_array($value) ? $value : [];
    }
}
