<?php

namespace App\Filament\Pages\Reports;

use App\Models\Manifest;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class ManifestReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';
    protected static ?string $navigationGroup = 'Reports';
    protected static string $view = 'filament.pages.report-page';

    public function table(Table $table): Table
    {
        return $table
            ->query(Manifest::query())
            ->columns([
                Tables\Columns\TextColumn::make('manifest_number')->searchable(),
                Tables\Columns\TextColumn::make('source_type')->searchable(),
                Tables\Columns\TextColumn::make('destination_type')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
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
                        echo "Manifest,Source,Destination,Status,Date\n";
                        foreach (Manifest::with(['status'])->cursor() as $manifest) {
                            echo "{$manifest->manifest_number},{$manifest->source_type},{$manifest->destination_type},{$manifest->status->name},{$manifest->created_at}\n";
                        }
                    }, 'manifests-report.csv'))
            ]);
    }
}
