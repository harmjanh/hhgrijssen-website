<?php

namespace Tests\Feature;

use App\Exports\ServicesExport;
use App\Filament\Resources\ServiceResource\Pages\HistoryServices;
use App\Filament\Resources\ServiceResource\Pages\ListServices;
use App\Models\Agenda;
use App\Models\AgendaItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ServiceOverviewTest extends TestCase
{
    use RefreshDatabase;

    private const SERVICES = [
        ['Kerktijden', 'ds. W. Kos - Reguliere dienst'],
        ['Erediensten', 'Leesdienst'],
        ['Erediensten', 'Rouwdienst mevr. Jansen'],
        ['Erediensten', 'Bezinningsuur'],
    ];

    private const OTHERS = [
        ['Collectemunten', 'Afhaalmoment collectemunten'],
        ['Agenda', 'mannenvereniging'],
        ['Agenda', 'kerkenraadsvergadering'],
        ['Verenigingen', 'KiBi-club'],
        ['Erediensten', 'Lezing Vrouwenvereniging'],
        ['Erediensten', 'Instroomcatechese'],
    ];

    private function item(array $item, $date): AgendaItem
    {
        $agenda = Agenda::where('title', $item[0])->first() ?? Agenda::factory()->create(['title' => $item[0]]);

        return AgendaItem::factory()->create([
            'agenda_id' => $agenda->id, 'title' => $item[1], 'start_date' => $date, 'end_date' => $date,
        ]);
    }

    private function services(array $items, $date)
    {
        return collect($items)->map(fn ($item) => Service::factory()->create(['agenda_item_id' => $this->item($item, $date)->id]));
    }

    public function test_overviews_only_show_church_services(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach ([[ListServices::class, now()->addDay()], [HistoryServices::class, now()->subDay()]] as [$page, $date]) {
            $services = $this->services(self::SERVICES, $date);
            $others = $this->services(self::OTHERS, $date);

            Livewire::test($page)
                ->assertCanSeeTableRecords($services)
                ->assertCanNotSeeTableRecords($others)
                ->assertCountTableRecords(count(self::SERVICES));
        }
    }

    public function test_export_only_contains_church_services(): void
    {
        $services = $this->services(self::SERVICES, now()->addDay());
        $this->services(self::OTHERS, now()->addDay());

        $exported = (new ServicesExport(now()->toDateString(), now()->addDays(2)->toDateString()))->collection();

        $this->assertEqualsCanonicalizing($services->pluck('id')->all(), $exported->pluck('id')->all());
    }

    public function test_no_services_are_created_for_other_agendas(): void
    {
        $service = $this->item(['Kerktijden', 'ds. W. Kos - Reguliere dienst'], now()->addDay());
        $this->item(['Collectemunten', 'Afhaalmoment collectemunten'], now()->addDay());
        $this->item(['Agenda', 'mannenvereniging'], now()->addDay());

        $this->artisan('app:create-services-command')->assertSuccessful();

        $this->assertSame([$service->id], Service::pluck('agenda_item_id')->all());
    }
}
