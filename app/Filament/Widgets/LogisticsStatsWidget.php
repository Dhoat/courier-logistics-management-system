<?php

namespace App\Filament\Widgets;

use App\Models\Bag;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\Manifest;
use App\Models\Shipment;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class LogisticsStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        // Simple metric counts
        $totalShipments = Shipment::count();
        $inTransitShipments = Shipment::whereHas('status', function($q) {
            $q->where('name', 'In Transit');
        })->count();
        $deliveredShipments = Shipment::whereHas('status', function($q) {
            $q->where('name', 'Delivered');
        })->count();

        $activeManifests = Manifest::whereHas('status', function($q) {
            $q->whereNotIn('name', ['Received', 'Completed']);
        })->count();
        
        $activeBags = Bag::whereHas('status', function($q) {
            $q->whereNotIn('name', ['Received', 'Completed']);
        })->count();

        $totalBranches = Branch::count();
        $totalHubs = Hub::count();

        return [
            Stat::make('Total Shipments', $totalShipments)
                ->description('All time shipments')
                ->descriptionIcon('heroicon-m-truck')
                ->chart([7, 2, 10, 3, 15, 4, 17])
                ->color('success'),
                
            Stat::make('In Transit', $inTransitShipments)
                ->description('Currently on the move')
                ->descriptionIcon('heroicon-m-arrow-path')
                ->color('warning'),
                
            Stat::make('Delivered', $deliveredShipments)
                ->description('Successfully delivered')
                ->descriptionIcon('heroicon-m-check-badge')
                ->color('success'),

            Stat::make('Active Manifests', $activeManifests)
                ->description('Pending processing')
                ->color('primary'),

            Stat::make('Active Bags', $activeBags)
                ->description('Pending processing')
                ->color('primary'),

            Stat::make('Branches', $totalBranches)
                ->description('Active branches')
                ->color('gray'),

            Stat::make('Hubs', $totalHubs)
                ->description('Active hubs')
                ->color('gray'),
        ];
    }
}
