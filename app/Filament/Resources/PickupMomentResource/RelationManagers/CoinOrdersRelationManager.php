<?php

namespace App\Filament\Resources\PickupMomentResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use App\Exports\CoinOrdersExport;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Maatwebsite\Excel\Facades\Excel;

class CoinOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'coinOrders';

    protected static ?string $title = 'Bestellingen';

    protected static ?string $modelLabel = 'Bestelling';

    protected static ?string $pluralModelLabel = 'Bestellingen';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Gebruiker')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Naam')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-mail')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('silver_coins')
                    ->label('Zilveren munten')
                    ->sortable(),
                Tables\Columns\TextColumn::make('gold_coins')
                    ->label('Gouden munten')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Totaal bedrag')
                    ->money('EUR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'paid' => 'Betaald',
                        'pending' => 'In behandeling',
                        'failed' => 'Mislukt',
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Aangemaakt op')
                    ->dateTime('d-m-Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'paid' => 'Betaald',
                        'pending' => 'In behandeling',
                        'failed' => 'Mislukt',
                    ]),
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Export naar Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function () {
                        $pickupMoment = $this->getOwnerRecord();
                        $export = new CoinOrdersExport($pickupMoment->id);
                        $filename = 'bestellingen_' . $pickupMoment->date->format('Y-m-d') . '.xlsx';

                        return Excel::download($export, $filename);
                    })
                    ->requiresConfirmation(false),
            ])
            ->recordActions([
                // Geen acties nodig - alleen weergave
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

