@extends('layouts.member')

@section('content')
    @php
        $resolvedCommunityId = data_get($community, 'id', $communityId);
        $isMember = (bool) $isMember;
        $isPendingMember = (bool) ($isPendingMember ?? false);
        $canManageCommunity = (bool) ($canManageCommunity ?? false);
        $coverImageUrl = data_get($community, 'cover_image_url');
        $members = is_array($members ?? null) ? $members : [];
        $joinRequests = is_array($joinRequests ?? null) ? $joinRequests : [];
        $visibility = strtolower((string) data_get($community, 'visibility', 'public'));
        $isPrivate = (bool) data_get($community, 'is_private', $visibility === 'private');
        $membersCount = data_get($community, 'members_count', data_get($community, 'members_count_total', count($members)));
        $postsCount = data_get($community, 'posts_count', count($posts));
    @endphp

    <div class="mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="relative h-72 bg-gradient-to-br from-emerald-500 via-teal-600 to-gray-900 sm:h-80">
            @if ($coverImageUrl)
                <img src="{{ $coverImageUrl }}" alt="Cover {{ data_get($community, 'name', 'komunitas') }}"
                    class="h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/10 to-transparent"></div>
            @else
                <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(255,255,255,0.28),transparent_28%),linear-gradient(135deg,#10b981,#0f766e,#111827)]"></div>
            @endif
        </div>

        <div class="p-5 sm:p-6">
            <a href="{{ route('member.communities.index') }}"
                class="text-sm font-medium text-emerald-600 hover:text-emerald-700 dark:text-emerald-400">
                Kembali ke komunitas
            </a>

            <div class="mt-4 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0">
                    <div class="mb-3 flex flex-wrap items-center gap-2">
                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide {{ $isPrivate ? 'bg-gray-950 text-white dark:bg-gray-100 dark:text-gray-950' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' }}">
                            {{ $isPrivate ? 'Private Community' : 'Public Community' }}
                        </span>
                        @if ($isPendingMember)
                            <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-amber-800">
                                Menunggu Persetujuan
                            </span>
                        @endif
                    </div>
                    <h1 class="text-3xl font-extrabold tracking-tight text-gray-950 dark:text-white sm:text-4xl">
                        {{ data_get($community, 'name', 'Komunitas') }}
                    </h1>
                    <p class="mt-3 max-w-4xl whitespace-pre-line text-sm leading-6 text-gray-600 dark:text-gray-300 sm:text-base">
                        {{ data_get($community, 'description', 'Belum ada deskripsi komunitas.') }}
                    </p>
                    @if ($isPrivate)
                        <p class="mt-3 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            Butuh persetujuan owner untuk bergabung.
                        </p>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
                        <button type="button" onclick="openCommunityMembersModal()"
                            class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 font-semibold hover:bg-gray-200 dark:bg-gray-900 dark:hover:bg-gray-700">
                            {{ $membersCount ?? 0 }} anggota
                        </button>
                        <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 font-semibold dark:bg-gray-900">
                            {{ $postsCount ?? 0 }} post
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if ($isMember)
                        <form method="POST" action="{{ route('member.communities.leave', $resolvedCommunityId) }}">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-md border border-red-200 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50 dark:border-red-900/70 dark:text-red-300 dark:hover:bg-red-950/30">
                                Leave Community
                            </button>
                        </form>
                    @elseif ($isPendingMember)
                        <button type="button" disabled
                            class="inline-flex items-center justify-center rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800">
                            Menunggu Persetujuan
                        </button>
                    @else
                        <form method="POST" action="{{ route('member.communities.join', $resolvedCommunityId) }}">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                {{ $isPrivate ? 'Request Join' : 'Join Community' }}
                            </button>
                        </form>
                    @endif

                    @if ($canManageCommunity)
                        <a href="{{ route('member.communities.edit', $resolvedCommunityId) }}"
                            class="inline-flex items-center justify-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-900">
                            Edit
                        </a>
                        <form method="POST" action="{{ route('member.communities.destroy', $resolvedCommunityId) }}"
                            onsubmit="return confirm('Hapus komunitas ini? Semua akses dan konten community dapat ikut terdampak.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center justify-center rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                                Delete
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    @if ($error)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ $error }}
        </div>
    @endif

    @if ($postsError)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ $postsError }}
        </div>
    @endif

    @if ($canManageCommunity)
        <section class="mb-6 rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Permintaan Bergabung</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Setujui atau tolak member yang menunggu akses.</p>
                </div>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    {{ count($joinRequests) }} pending
                </span>
            </div>

            <div class="mt-4 space-y-3">
                @forelse ($joinRequests as $requestMember)
                    @php
                        $requestMemberId = data_get($requestMember, 'id')
                            ?? data_get($requestMember, 'member_id')
                            ?? data_get($requestMember, 'membership.id')
                            ?? data_get($requestMember, 'pivot.id');
                        $requestMemberName = data_get($requestMember, 'name', data_get($requestMember, 'user.name', data_get($requestMember, 'community_user.name', 'Member komunitas')));
                        $requestMemberEmail = data_get($requestMember, 'email', data_get($requestMember, 'user.email', data_get($requestMember, 'community_user.email')));
                    @endphp

                    <div class="flex flex-col gap-3 rounded-lg border border-gray-200 p-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-semibold text-gray-900 dark:text-white">{{ $requestMemberName }}</p>
                            @if ($requestMemberEmail)
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $requestMemberEmail }}</p>
                            @endif
                        </div>

                        @if ($requestMemberId)
                            <div class="flex gap-2">
                                <form method="POST" action="{{ route('member.communities.members.approve', [$resolvedCommunityId, $requestMemberId]) }}">
                                    @csrf
                                    <button type="submit"
                                        class="rounded-md bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('member.communities.members.reject', [$resolvedCommunityId, $requestMemberId]) }}">
                                    @csrf
                                    <button type="submit"
                                        class="rounded-md border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">
                                        Reject
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">
                        Belum ada permintaan bergabung.
                    </p>
                @endforelse
            </div>
        </section>
    @endif

    @if ($isMember)
        <section class="mb-6 rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Buat Diskusi</h2>
            <form method="POST" action="{{ route('member.communities.posts.store', $resolvedCommunityId) }}"
                enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Judul</label>
                    <input id="title" name="title" type="text" value="{{ old('title') }}" maxlength="255"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label for="body" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Isi Diskusi</label>
                    <textarea id="body" name="body" rows="4" required maxlength="5000"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('body') }}</textarea>
                </div>
                <div>
                    <label for="images" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gambar</label>
                    <input id="images" name="images[]" type="file" multiple accept="image/*"
                        class="mt-1 block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-emerald-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-emerald-700 dark:text-gray-300">
                </div>
                <div class="flex justify-end">
                    <button type="submit"
                        class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                        Kirim Diskusi
                    </button>
                </div>
            </form>
        </section>
    @else
        <div class="mb-6 rounded-lg border {{ $isPendingMember ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }} px-4 py-3 text-sm">
            {{ $isPendingMember ? 'Permintaan bergabung sedang menunggu persetujuan. Setelah aktif, kamu bisa membuat diskusi, komentar, dan balasan.' : 'Join community untuk membuat diskusi, komentar, dan balasan.' }}
        </div>
    @endif

    <div class="space-y-5">
        @forelse ($posts as $postIndex => $post)
            @php
                $postId = data_get($post, 'id');
                $authorName = data_get($post, 'user.name', data_get($post, 'author.name', data_get($post, 'community_user.name', 'Member komunitas')));
                $body = data_get($post, 'body', data_get($post, 'content', ''));
                $mediaUrls = data_get($post, 'media_urls', []);
                $comments = data_get($post, 'comments', []);
                $comments = is_array($comments) ? $comments : [];
                $isLiked = (bool) (data_get($post, 'is_liked') ?? data_get($post, 'liked') ?? data_get($post, 'has_liked') ?? false);

                // Hitung total replies di post ini
                $totalReplies = 0;
                foreach ($comments as $c) {
                    $r = data_get($c, 'replies', []);
                    if (is_array($r) && !array_is_list($r) && isset($r['data'])) $r = $r['data'];
                    $totalReplies += is_array($r) ? count($r) : 0;
                }
            @endphp

            <article class="rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="border-b border-gray-100 p-6 dark:border-gray-700">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h2 class="text-2xl font-extrabold leading-snug text-gray-950 dark:text-white">
                                {{ data_get($post, 'title', 'Diskusi komunitas') }}
                            </h2>
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Dibuat oleh {{ $authorName }}
                                @if (data_get($post, 'created_at'))
                                    <span class="mx-1">-</span>{{ data_get($post, 'created_at') }}
                                @endif
                            </p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600 dark:bg-gray-900 dark:text-gray-300 whitespace-nowrap">
                            {{ count($comments) }} komentar
                        </span>
                    </div>

                    <p class="mt-5 whitespace-pre-line leading-7 text-gray-700 dark:text-gray-300" style="font-size: 1.05rem;">
                        {{ $body }}
                    </p>

                    @if (count($mediaUrls) > 0)
                        <div class="mt-5 grid gap-3 {{ count($mediaUrls) === 1 ? 'grid-cols-1 max-w-md' : 'grid-cols-2 sm:grid-cols-3' }}">
                            @foreach ($mediaUrls as $mediaUrl)
                                <a href="{{ $mediaUrl }}" target="_blank"
                                    class="block overflow-hidden rounded-lg border border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900">
                                    <img src="{{ $mediaUrl }}" alt="Media diskusi"
                                        class="w-full object-cover transition hover:scale-[1.02]"
                                        style="height: 160px;">
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-6 flex flex-wrap items-center gap-4 border-t border-gray-100 pt-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <span>{{ data_get($post, 'likes_count', 0) }} suka</span>
                        <span>{{ data_get($post, 'comments_count', count($comments)) }} balasan diskusi</span>

                        @if ($isMember && $postId)
                            @if ($isLiked)
                                <form method="POST" action="{{ route('member.community-posts.unlike', $postId) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-red-600 hover:text-red-700">Unlike</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('member.community-posts.like', $postId) }}">
                                    @csrf
                                    <button type="submit" class="font-semibold text-emerald-600 hover:text-emerald-700">Like</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>

                <div class="bg-gray-50 p-5 dark:bg-gray-900/40">

                    {{-- Header komentar: satu tombol toggle untuk semua replies di post ini --}}
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">Komentar</h3>
                        @if ($totalReplies > 0)
                            <button
                                type="button"
                                onclick="toggleAllReplies(this, 'replies-post-{{ $postIndex }}')"
                                class="text-xs font-medium text-emerald-700 hover:underline dark:text-emerald-400">
                                Lihat Balasan ({{ $totalReplies }})
                            </button>
                        @endif
                    </div>

                    {{-- Daftar komentar: SELALU tampil, yang sembunyi hanya bagian replies-nya --}}
                    <div class="space-y-4">
                        @forelse ($comments as $comment)
                            @php
                                $commentId = data_get($comment, 'id');
                                $commentAuthor = data_get($comment, 'user.name', data_get($comment, 'author.name', data_get($comment, 'community_user.name', 'Member komunitas')));
                                $commentBody = data_get($comment, 'body', data_get($comment, 'content', ''));
                                $replies = data_get($comment, 'replies', []);
                                if (is_array($replies) && ! array_is_list($replies) && isset($replies['data'])) {
                                    $replies = $replies['data'];
                                }
                                $replies = is_array($replies) ? $replies : [];
                            @endphp

                            <div class="rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
                                {{-- Komentar utama: selalu tampil --}}
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $commentAuthor }}</p>
                                <p class="mt-1 whitespace-pre-line text-sm leading-6 text-gray-700 dark:text-gray-300">
                                    {{ $commentBody }}
                                </p>

                                {{-- Replies: hidden by default, muncul saat tombol "Lihat Balasan" di header diklik --}}
                                @if (count($replies) > 0)
                                    <div class="replies-post-{{ $postIndex }} hidden mt-4 space-y-3 border-l-2 border-emerald-200 pl-4 dark:border-emerald-800">
                                        @foreach ($replies as $reply)
                                            <div class="rounded-md bg-gray-50 px-3 py-2 dark:bg-gray-900">
                                                <p class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                                    {{ data_get($reply, 'user.name', data_get($reply, 'author.name', data_get($reply, 'community_user.name', 'Member komunitas'))) }}
                                                </p>
                                                <p class="mt-1 whitespace-pre-line text-sm text-gray-600 dark:text-gray-400">
                                                    {{ data_get($reply, 'body', data_get($reply, 'content', '')) }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Form balas: selalu tampil jika member --}}
                                @if ($isMember && $commentId)
                                    <form method="POST" action="{{ route('member.community-comments.reply', $commentId) }}" class="mt-4 flex flex-col gap-2 sm:flex-row">
                                        @csrf
                                        <input type="hidden" name="community_id" value="{{ $resolvedCommunityId }}">
                                        <textarea name="body" required maxlength="2000" rows="1"
                                            class="min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                            placeholder="Tulis balasan..."></textarea>
                                        <button type="submit"
                                            class="rounded-md border border-emerald-600 px-3 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 dark:text-emerald-300">
                                            Balas
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="rounded-lg bg-white p-4 text-sm text-gray-500 shadow-sm dark:bg-gray-800 dark:text-gray-400">
                                Belum ada komentar. Jadilah yang pertama memulai diskusi.
                            </p>
                        @endforelse
                    </div>

                    {{-- Form tulis komentar baru --}}
                    @if ($isMember)
                        <form method="POST" action="{{ route('member.community-posts.comments.store', $postId) }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                            @csrf
                            <input type="hidden" name="community_id" value="{{ $resolvedCommunityId }}">
                            <textarea name="body" required maxlength="2000" rows="2"
                                class="min-w-0 flex-1 rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white"
                                placeholder="Tulis komentar..."></textarea>
                            <button type="submit"
                                class="rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 dark:bg-emerald-600 dark:hover:bg-emerald-700">
                                Kirim
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
                <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada diskusi di komunitas ini.</p>
            </div>
        @endforelse
    </div>

    <div id="communityMembersModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4"
        onclick="if (event.target === this) closeCommunityMembersModal()">
        <div class="w-full overflow-y-auto rounded-2xl bg-white shadow-2xl dark:bg-gray-800"
            style="max-width: 520px; max-height: 80vh;">
            <div class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-gray-100 bg-white px-6 pb-4 pt-6 dark:border-gray-700 dark:bg-gray-800">
                <div>
                    <h2 class="text-lg font-bold text-gray-950 dark:text-white">Anggota Community</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ count($members) }} anggota terdaftar</p>
                </div>
                <button type="button" onclick="closeCommunityMembersModal()"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xl font-semibold leading-none text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-900 dark:hover:text-white"
                    aria-label="Tutup modal anggota">
                    &times;
                </button>
            </div>

            <div class="space-y-3 p-6">
                <div class="space-y-3">
                    @forelse ($members as $member)
                        @php
                            $memberName = data_get($member, 'name', data_get($member, 'user.name', data_get($member, 'community_user.name', 'Member komunitas')));
                            $memberEmail = data_get($member, 'email', data_get($member, 'user.email', data_get($member, 'community_user.email')));
                            $memberRole = data_get($member, 'role', data_get($member, 'membership.role', data_get($member, 'pivot.role', data_get($member, 'community_user.role', '-'))));
                            $memberStatus = data_get($member, 'status', data_get($member, 'membership.status', data_get($member, 'pivot.status', data_get($member, 'community_user.status', '-'))));
                            $memberInitial = strtoupper(substr(trim((string) $memberName), 0, 1));
                        @endphp

                        <div class="flex items-center gap-4 rounded-xl border border-gray-100 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900/60">
                            <div class="flex aspect-square h-12 w-12 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-sm font-bold text-white">
                                {{ $memberInitial ?: '?' }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-gray-950 dark:text-white">{{ $memberName }}</p>
                                <p class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">{{ $memberEmail ?: 'Email tidak tersedia' }}</p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1.5 text-xs font-semibold">
                                <span class="rounded-full bg-white px-2.5 py-1 text-gray-700 ring-1 ring-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:ring-gray-700">
                                    {{ ucfirst((string) $memberRole) }}
                                </span>
                                <span class="rounded-full px-2.5 py-1 {{ strtolower((string) $memberStatus) === 'active' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' }}">
                                    {{ ucfirst((string) $memberStatus) }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="rounded-xl bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">
                            Belum ada data anggota.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <script>
        function openCommunityMembersModal() {
            const modal = document.getElementById('communityMembersModal');
            if (!modal) return;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function closeCommunityMembersModal() {
            const modal = document.getElementById('communityMembersModal');
            if (!modal) return;

            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeCommunityMembersModal();
            }
        });

        function toggleAllReplies(btn, groupClass) {
            const allReplies = document.querySelectorAll('.' + groupClass);
            if (allReplies.length === 0) return;

            const isCurrentlyHidden = allReplies[0].classList.contains('hidden');

            allReplies.forEach(function(el) {
                el.classList.toggle('hidden', !isCurrentlyHidden);
            });

            const match = btn.textContent.match(/\((\d+)\)/);
            const count = match ? match[1] : '';
            btn.textContent = isCurrentlyHidden
                ? 'Sembunyikan Balasan (' + count + ')'
                : 'Lihat Balasan (' + count + ')';
        }
    </script>
@endsection
