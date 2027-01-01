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
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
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

    public function test_export_shows_particularities_and_separates_months(): void
    {
        foreach ([
            ['2027-01-03 10:00', 'ds. W. Kos - Reguliere dienst'],
            ['2027-01-10 10:00', 'Ds. W. Kos'],
            ['2027-01-17 10:00', 'ds. W. Kos - Heilige Doop'],
            ['2027-02-07 10:00', 'Reguliere dienst'],
            ['2027-02-14 18:30', 'ds. H. Lassche (aangepaste dienst)'],
            ['2027-02-19 14:00', 'Huwelijksdienst - Jansen - Pietersen'],
            ['2028-02-06 10:00', 'Leesdienst'],
        ] as [$date, $title]) {
            $this->services([['Kerktijden', $title]], $date);
        }

        $file = tempnam(sys_get_temp_dir(), 'export');
        file_put_contents($file, Excel::raw(new ServicesExport('2027-01-01', '2028-12-31'), \Maatwebsite\Excel\Excel::XLSX));
        $rows = IOFactory::load($file)->getActiveSheet()->toArray();
        unlink($file);

        $this->assertSame([
            ['Bijzonderheid', 'Datum', 'Aanvangstijd'],
            [null, '03-01-2027', '10:00'],
            [null, '10-01-2027', '10:00'],
            ['Heilige Doop', '17-01-2027', '10:00'],
            [null, null, null],
            [null, '07-02-2027', '10:00'],
            ['Aangepaste dienst', '14-02-2027', '18:30'],
            ['Huwelijksdienst - Jansen - Pietersen', '19-02-2027', '14:00'],
            [null, null, null],
            ['Leesdienst', '06-02-2028', '10:00'],
        ], array_map(fn ($row) => array_map(fn ($cell) => $cell === '' ? null : $cell, $row), $rows));
    }

    public function test_export_without_services_only_has_headings(): void
    {
        $this->assertCount(0, (new ServicesExport('2027-01-01', '2027-12-31'))->collection());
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
