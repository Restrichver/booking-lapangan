<x-guest-layout>
    <div class="mb-8 text-center">
        <h2 class="text-3xl font-bold text-gray-900">Buat Akun <span class="text-green-600">Baru</span></h2>
        <p class="text-gray-500 mt-2">Daftar sekarang untuk mulai booking lapangan yang anda inginkan.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Nama Lengkap')" class="text-gray-700 font-medium" />
            <x-text-input id="name" class="block mt-1 w-full border-gray-300 focus:border-green-500 focus:ring-green-500 shadow-sm" 
                type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Masukkan nama lengkap" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" class="text-gray-700 font-medium" />
            <x-text-input id="email" class="block mt-1 w-full border-gray-300 focus:border-green-500 focus:ring-green-500 shadow-sm" 
                type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="contoh@email.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('No. Telepon')" class="text-gray-700 font-medium" />
            <div class="relative mt-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <span class="text-gray-400 text-sm">+62</span>
                </div>
                <x-text-input id="phone" class="block pl-11 w-full border-gray-300 focus:border-green-500 focus:ring-green-500 shadow-sm" 
                    type="tel" name="phone" :value="old('phone')" required autocomplete="tel" placeholder="8123456789" />
            </div>
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <x-input-label for="password" :value="__('Password')" class="text-gray-700 font-medium" />
                <x-text-input id="password" class="block mt-1 w-full border-gray-300 focus:border-green-500 focus:ring-green-500 shadow-sm"
                    type="password" name="password" required autocomplete="new-password" placeholder="••••••••" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="password_confirmation" :value="__('Konfirmasi Password')" class="text-gray-700 font-medium" />
                <x-text-input id="password_confirmation" class="block mt-1 w-full border-gray-300 focus:border-green-500 focus:ring-green-500 shadow-sm"
                    type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="pt-2 space-y-3">
            <a href="/auth/google"
            class="w-full flex items-center justify-center gap-3 px-6 py-3 bg-white border border-gray-300 rounded-xl shadow-sm hover:shadow-md transition duration-150">
                <img src="{{ asset('storage/images/google_logo.png') }}"
                    alt="Google"
                    class="w-5 h-5">
                <span class="text-gray-700 font-medium">
                    Masuk dengan Google
                </span>
            </a>
            <button type="submit" class="w-full inline-flex justify-center items-center px-6 py-3 bg-green-600 border border-transparent rounded-xl font-bold text-white uppercase tracking-widest hover:bg-green-700 active:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-lg shadow-green-100">
                {{ __('Daftar Sekarang') }}
            </button>
        </div>

        <div class="flex items-center justify-center mt-6 py-4 border-t border-gray-100">
            <span class="text-sm text-gray-600">Sudah punya akun?</span>
            <a class="ml-2 underline text-sm font-bold text-green-600 hover:text-green-700 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500" href="{{ route('login') }}">
                {{ __('Login') }}
            </a>
        </div>
    </form>
</x-guest-layout>