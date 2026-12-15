@extends('layouts.member')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Komunitas</h1>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Temukan komunitas olahraga yang tersedia.</p>
        </div>
        <a href="{{ route('member.communities.create') }}"
            class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
            Buat Komunitas
        </a>
    </div>

    @if ($error)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ $error }}
        </div>
    @endif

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

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
        @forelse ($communities as $community)
            @php
                $communityId = data_get($community, 'id');
                $isMember = (bool) data_get($community, 'is_member', false);
                $isPendingMember = (bool) data_get($community, 'is_pending_member', false);
                $visibility = strtolower((string) data_get($community, 'visibility', 'public'));
                $isPrivate = (bool) data_get($community, 'is_private', $visibility === 'private');
                $coverImageUrl = data_get($community, 'cover_image_url');
            @endphp

            <article class="overflow-hidden rounded-lg bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:bg-gray-800">
                <a href="{{ route('member.communities.show', $communityId) }}"
                    class="block h-32 bg-gradient-to-br from-emerald-500 via-teal-600 to-gray-900">
                    @if ($coverImageUrl)
                        <img src="{{ $coverImageUrl }}" alt="Cover {{ data_get($community, 'name', 'komunitas') }}"
                            class="h-full w-full object-cover">
                    @endif
                </a>

                <div class="p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <span class="mb-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $isPrivate ? 'bg-gray-900 text-white dark:bg-gray-100 dark:text-gray-900' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' }}">
                                {{ $isPrivate ? 'Private' : 'Public' }}
                            </span>
                            <a href="{{ route('member.communities.show', $communityId) }}"
                                class="text-lg font-semibold text-gray-900 hover:text-emerald-700 dark:text-white dark:hover:text-emerald-400">
                                {{ data_get($community, 'name', 'Komunitas') }}
                            </a>
                            <p class="mt-2 line-clamp-3 text-sm text-gray-500 dark:text-gray-400">
                                {{ data_get($community, 'description', 'Belum ada deskripsi komunitas.') }}
                            </p>
                            @if ($isPrivate)
                                <p class="mt-2 text-xs font-medium text-gray-600 dark:text-gray-300">
                                    Butuh persetujuan owner untuk bergabung.
                                </p>
                            @endif
                        </div>

                        @if ($isMember)
                            <form method="POST" action="{{ route('member.communities.leave', $communityId) }}">
                                @csrf
                                <button type="submit"
                                    class="rounded-md border border-red-200 px-3 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">
                                    Leave
                                </button>
                            </form>
                        @elseif ($isPendingMember)
                            <button type="button" disabled
                                class="rounded-md border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">
                                Menunggu
                            </button>
                        @else
                            <form method="POST" action="{{ route('member.communities.join', $communityId) }}">
                                @csrf
                                <button type="submit"
                                    class="rounded-md bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700">
                                    {{ $isPrivate ? 'Request Join' : 'Join' }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                        @if (data_get($community, 'members_count') !== null)
                            <span>{{ data_get($community, 'members_count') }} anggota</span>
                        @endif
                        @if (data_get($community, 'posts_count') !== null)
                            <span>{{ data_get($community, 'posts_count') }} post</span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800 md:col-span-2 lg:col-span-3">
                <p class="text-sm text-gray-500 dark:text-gray-400">Belum ada komunitas yang tersedia.</p>
            </div>
        @endforelse
    </div>
@endsection
