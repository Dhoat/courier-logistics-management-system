<?php

namespace App\Filament\Pages\Reports;

use App\Models\DeliveryPod;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class DeliveryReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';
    protected static ?string $navigationGroup = 'Reports';
    protected static string $view = 'filament.pages.report-page';

    public function table(Table $table): Table
    {
        return $table
            ->query(DeliveryPod::query())
            ->columns([
                Tables\Columns\TextColumn::make('shipment.awb_number')->searchable(),
                Tables\Columns\TextColumn::make('receiver_name')->searchable(),
                Tables\Columns\TextColumn::make('deliveredBy.name')->label('Driver')->searchable(),
                Tables\Columns\TextColumn::make('created_at')->label('Delivered At')->dateTime()->sortable(),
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
                        echo "AWB,Receiver,Driver,Delivered At\n";
                        foreach (DeliveryPod::with(['shipment', 'deliveredBy'])->cursor() as $pod) {
                            echo "{$pod->shipment->awb_number},{$pod->receiver_name},{$pod->deliveredBy->name},{$pod->created_at}\n";
                        }
                    }, 'deliveries-report.csv'))
            ]);
    }
}
