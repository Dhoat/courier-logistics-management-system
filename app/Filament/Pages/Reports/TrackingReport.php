<?php

namespace App\Filament\Pages\Reports;

use App\Models\TrackingHistory;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class TrackingReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    protected static ?string $navigationGroup = 'Reports';
    protected static string $view = 'filament.pages.report-page';

    public function table(Table $table): Table
    {
        return $table
            ->query(TrackingHistory::query())
            ->columns([
                Tables\Columns\TextColumn::make('shipment.awb_number')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('location')->searchable(),
                Tables\Columns\TextColumn::make('updatedBy.name')->label('User')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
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
            ])
            ->headerActions([
                Tables\Actions\Action::make('exportCsv')
                    ->label('Export CSV')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(fn () => response()->streamDownload(function () {
                        echo "AWB,Status,Location,User,Timestamp\n";
                        foreach (TrackingHistory::with(['shipment', 'status', 'updatedBy'])->cursor() as $track) {
                            $user = $track->updatedBy ? $track->updatedBy->name : 'System';
                            echo "{$track->shipment->awb_number},{$track->status->name},{$track->location},{$user},{$track->created_at}\n";
                        }
                    }, 'tracking-report.csv'))
            ]);
    }
}
