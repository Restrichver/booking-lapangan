<?php

namespace App\Filament\Widgets;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Member;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $todayBookings = Booking::whereDate('booking_date', today())->count();
        $pendingPayments = Booking::where('payment_status', 'pending')->count();
        $totalMembers = Member::where('is_active', true)->count();
        $availableCourts = Court::where('is_available', true)->count();

        $todayRevenue = Booking::whereDate('booking_date', today())
            ->where('payment_status', 'paid')
            ->sum('total_price');

        $monthlyRevenue = Booking::whereMonth('booking_date', now()->month)
            ->whereYear('booking_date', now()->year)
            ->where('payment_status', 'paid')
            ->sum('total_price');

        return [
            Stat::make('Booking Hari Ini', $todayBookings)
                ->description('Total reservasi hari ini')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('success')
                ->chart([7, 3, 4, 5, 6, 3, 5]),

            Stat::make('Menunggu Pembayaran', $pendingPayments)
                ->description('Booking belum dibayar')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingPayments > 5 ? 'danger' : 'warning'),

            Stat::make('Total Member Aktif', $totalMembers)
                ->description('Member terdaftar')
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('Lapangan Tersedia', $availableCourts)
                ->description('Siap digunakan')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('Pendapatan Hari Ini', 'Rp ' . number_format($todayRevenue, 0, ',', '.'))
                ->description('Revenue hari ini')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Pendapatan Bulan Ini', 'Rp ' . number_format($monthlyRevenue, 0, ',', '.'))
                ->description('Revenue bulan ' . now()->format('F'))
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),
        ];
    }
}
