@extends('layouts.member')

@section('content')
    <div class="mb-6">
        <a href="{{ route('member.communities.index') }}"
            class="text-sm font-medium text-emerald-600 hover:text-emerald-700 dark:text-emerald-400">
            Kembali ke komunitas
        </a>
        <h1 class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">Buat Komunitas</h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Buat ruang diskusi baru untuk member lapangan.
        </p>
    </div>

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

    <section class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
        <form method="POST" action="{{ route('member.communities.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nama Komunitas</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Deskripsi</label>
                <textarea id="description" name="description" rows="5" required maxlength="2000"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('description') }}</textarea>
            </div>

            <div>
                <p class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipe Komunitas</p>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-emerald-300 dark:border-gray-700 dark:hover:border-emerald-700">
                        <input type="radio" name="visibility" value="public" required
                            {{ old('visibility', 'public') === 'public' ? 'checked' : '' }}
                            class="mt-1 border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold text-gray-900 dark:text-white">Public</span>
                            <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">Semua orang bisa langsung join.</span>
                        </span>
                    </label>

                    <label class="flex cursor-pointer gap-3 rounded-lg border border-gray-200 p-4 transition hover:border-emerald-300 dark:border-gray-700 dark:hover:border-emerald-700">
                        <input type="radio" name="visibility" value="private"
                            {{ old('visibility') === 'private' ? 'checked' : '' }}
                            class="mt-1 border-gray-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold text-gray-900 dark:text-white">Private</span>
                            <span class="mt-1 block text-sm text-gray-500 dark:text-gray-400">Anggota perlu approval owner/admin.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div>
                <label for="cover_image" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cover Image</label>
                <input id="cover_image" name="cover_image" type="file" accept="image/*"
                    class="mt-1 block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-emerald-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-emerald-700 dark:text-gray-300">
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('member.communities.index') }}"
                    class="rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-900">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    Simpan Komunitas
                </button>
            </div>
        </form>
    </section>
@endsection
