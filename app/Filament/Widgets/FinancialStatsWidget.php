<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinancialStatsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $totalRevenue = Invoice::whereHas('status', function($q) {
            $q->where('name', 'Paid');
        })->sum('total_amount');

        $pendingRevenue = Invoice::whereHas('status', function($q) {
            $q->where('name', 'Pending');
        })->sum('total_amount');

        return [
            Stat::make('Total Revenue', 'INR ' . number_format($totalRevenue, 2))
                ->description('Paid invoices')
                ->descriptionIcon('heroicon-m-currency-rupee')
                ->color('success'),

            Stat::make('Pending Receivables', 'INR ' . number_format($pendingRevenue, 2))
                ->description('Unpaid invoices')
                ->descriptionIcon('heroicon-m-clock')
                ->color('danger'),
        ];
    }
}
