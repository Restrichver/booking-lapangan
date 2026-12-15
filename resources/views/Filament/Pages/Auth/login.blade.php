<x-filament-panels::page>
    <div class="min-h-screen flex">

        <!-- LEFT SIDE (branding / gambar) -->
        <div class="hidden md:flex w-1/2 bg-emerald-600 items-center justify-center text-white p-10">
            <div class="text-center">
                <img src="{{ asset('storage/images/logo.png') }}" class="h-16 mx-auto mb-4">
                <h1 class="text-3xl font-bold">Court Booking</h1>
                <p class="mt-2 text-sm opacity-80">
                    Sistem manajemen booking lapangan
                </p>
            </div>
        </div>

        <!-- RIGHT SIDE (form login) -->
        <div class="w-full md:w-1/2 flex items-center justify-center bg-gray-100">

            <div class="w-full max-w-md bg-white p-8 rounded-2xl shadow-lg">

                <!-- Header -->
                <div class="text-center mb-6">
                    <h2 class="text-2xl font-bold">Welcome Back 👋</h2>
                    <p class="text-gray-500 text-sm">
                        Silakan login ke akun admin
                    </p>
                </div>

                <!-- FORM FILAMENT -->
                {{ $this->form }}

            </div>

        </div>

    </div>
</x-filament-panels::page>