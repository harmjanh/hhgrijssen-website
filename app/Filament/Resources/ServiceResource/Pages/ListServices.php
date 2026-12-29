<?php

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Resources\ServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListServices extends ListRecords
{
    protected static string $resource = ServiceResource::class;

    protected static ?string $title = 'Komende diensten';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Add New Service'),
            Actions\Action::make('history')
                ->label('Historie')
                ->url(ServiceResource::getUrl('history')),
            Actions\Action::make('youtube')
                ->label('YouTube koppelen')
                ->icon('heroicon-o-link')
                ->color('gray')
                ->visible(fn () => auth()->user()?->role === 'admin')
                ->url(route('youtube.oauth.redirect')),
        ];
    }

    protected function getTableQuery(): Builder
    {
        return parent::getTableQuery()
            ->where('agenda_items.start_date', '>=', now())
            ->reorder('agenda_items.start_date', 'asc');
    }
}
