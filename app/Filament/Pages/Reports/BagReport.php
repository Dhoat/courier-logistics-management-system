<?php

namespace App\Filament\Pages\Reports;

use App\Models\Bag;
use Filament\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables;
use Filament\Forms\Components\DatePicker;
use Illuminate\Database\Eloquent\Builder;

class BagReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';
    protected static ?string $navigationGroup = 'Reports';
    protected static string $view = 'filament.pages.report-page';

    public function table(Table $table): Table
    {
        return $table
            ->query(Bag::query())
            ->columns([
                Tables\Columns\TextColumn::make('bag_number')->searchable(),
                Tables\Columns\TextColumn::make('seal_number')->searchable(),
                Tables\Columns\TextColumn::make('sourceHub.name')->searchable(),
                Tables\Columns\TextColumn::make('destinationHub.name')->searchable(),
                Tables\Columns\TextColumn::make('status.name')->badge(),
                Tables\Columns\TextColumn::make('weight'),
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
                        echo "Bag,Seal,Source,Destination,Status,Weight\n";
                        foreach (Bag::with(['sourceHub', 'destinationHub', 'status'])->cursor() as $bag) {
                            echo "{$bag->bag_number},{$bag->seal_number},{$bag->sourceHub->name},{$bag->destinationHub->name},{$bag->status->name},{$bag->weight}\n";
                        }
                    }, 'bags-report.csv'))
            ]);
    }
}
