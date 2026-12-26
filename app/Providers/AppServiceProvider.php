<?php

namespace App\Providers;

use App\Models\AgendaItem;
use App\Models\PickupMoment;
use App\Observers\AgendaItemObserver;
use App\Observers\PickupMomentObserver;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        // Beheer: secties over de volle breedte en filters die direct werken
        Section::configureUsing(fn (Section $section) => $section->columnSpanFull());
        Tabs::configureUsing(fn (Tabs $tabs) => $tabs->columnSpanFull());
        Table::configureUsing(fn (Table $table) => $table->deferFilters(false));

        // Register observers
        AgendaItem::observe(AgendaItemObserver::class);
        PickupMoment::observe(PickupMomentObserver::class);
    }
}
