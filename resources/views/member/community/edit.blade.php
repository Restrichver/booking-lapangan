@extends('layouts.member')

@section('content')
    @php
        $resolvedCommunityId = data_get($community, 'id', $communityId);
        $coverImageUrl = data_get($community, 'cover_image_url');
        $visibility = old('visibility', strtolower((string) data_get($community, 'visibility', data_get($community, 'is_private') ? 'private' : 'public')));
    @endphp

    <div class="mb-6">
        <a href="{{ route('member.communities.show', $resolvedCommunityId) }}"
            class="text-sm font-medium text-emerald-600 hover:text-emerald-700 dark:text-emerald-400">
            Kembali ke detail komunitas
        </a>
        <h1 class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">Edit Komunitas</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Perbarui nama, deskripsi, dan tipe komunitas.
        </p>
    </div>

    @if ($error)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ $error }}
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

    <section class="overflow-hidden rounded-lg bg-white shadow-sm dark:bg-gray-800">
        <div class="h-48 bg-gradient-to-br from-emerald-500 via-teal-600 to-gray-900">
            @if ($coverImageUrl)
                <img src="{{ $coverImageUrl }}" alt="Cover {{ data_get($community, 'name', 'komunitas') }}"
                    class="h-full w-full object-cover">
            @endif
        </div>

        <form method="POST" action="{{ route('member.communities.update', $resolvedCommunityId) }}" class="space-y-5 p-6">
            @csrf
            @method('PUT')

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Komunitas</label>
                <input id="name" name="name" type="text" value="{{ old('name', data_get($community, 'name')) }}" required maxlength="255"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Deskripsi</label>
                <textarea id="description" name="description" rows="6" required maxlength="2000"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('description', data_get($community, 'description')) }}</textarea>
            </div>

            <div>
                <p class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipe Komunitas</p>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-emerald-300 dark:border-gray-700 dark:hover:border-emerald-700">
                        <input type="radio" name="visibility" value="public" required
                            {{ $visibility === 'public' ? 'checked' : '' }}
                            class="mt-1 border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold text-gray-900 dark:text-white">Public</span>
                            <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">Semua orang bisa langsung join.</span>
                        </span>
                    </label>

                    <label class="flex cursor-pointer gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-emerald-300 dark:border-gray-700 dark:hover:border-emerald-700">
                        <input type="radio" name="visibility" value="private"
                            {{ $visibility === 'private' ? 'checked' : '' }}
                            class="mt-1 border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold text-gray-900 dark:text-white">Private</span>
                            <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">Anggota perlu approval owner/admin.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('member.communities.show', $resolvedCommunityId) }}"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-900">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </section>
@endsection
