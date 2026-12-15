<?php

namespace App\Providers;

use App\Models\Booking;
use App\Policies\BookingPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\Facades\Blade;

// 🔥 TAMBAH INI
use Midtrans\Config;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {

        FilamentView::registerRenderHook(
        'panels::auth.login.form.after',
        fn (): string => Blade::render('
            <div class="text-center mt-4">
                <a href="/" class="text-gray-500 hover:text-primary-600 transition text-sm">
                    &larr; Kembali ke Beranda
                </a>
            </div>
        '),
    );
        Gate::policy(Booking::class, BookingPolicy::class);

        // 🔥 INI PENTING BANGET
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
}