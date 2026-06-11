<?php

namespace App\Filament\Pages\Reports;

use App\Models\Shipment;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class ShipmentReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Reports';
    protected static string $view = 'filament.pages.report-page';

    public function table(Table $table): Table
    {
        return $table
            ->query(Shipment::query())
            ->columns([
                Tables\Columns\TextColumn::make('awb_number')->searchable(),
                Tables\Columns\TextColumn::make('shipment_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('originBranch.name')->label('Origin')->searchable(),
                Tables\Columns\TextColumn::make('destinationBranch.name')->label('Destination')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('weight'),
                Tables\Columns\TextColumn::make('charges')->money('INR'),
            ])
            ->filters([
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from'),
                        DatePicker::make('created_until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
                Tables\Filters\SelectFilter::make('status_id')
                    ->relationship('status', 'name')
                    ->label('Status'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('exportCsv')
                    ->label('Export CSV')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(fn () => response()->streamDownload(function () {
                        // Implement raw CSV generation logic
                        echo "AWB,Date,Origin,Destination,Status,Weight,Charges\n";
                        foreach (Shipment::with(['originBranch', 'destinationBranch', 'status'])->cursor() as $shipment) {
                            echo "{$shipment->awb_number},{$shipment->shipment_date},{$shipment->originBranch->name},{$shipment->destinationBranch->name},{$shipment->status->name},{$shipment->weight},{$shipment->charges}\n";
                        }
                    }, 'shipments-report.csv'))
            ]);
    }
}
