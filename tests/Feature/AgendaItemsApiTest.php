<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\AgendaItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgendaItemsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_items_on_the_last_day_of_the_range_are_included(): void
    {
        $item = AgendaItem::factory()->create([
            'start_date' => '2026-12-31 19:00:00',
            'end_date' => '2026-12-31 20:00:00',
        ]);

        $this->getJson(route('agenda.items', ['start_date' => '2026-11-29', 'end_date' => '2026-12-31']))
            ->assertOk()
            ->assertJsonFragment(['id' => $item->id]);
    }

    public function test_items_outside_the_range_are_excluded(): void
    {
        AgendaItem::factory()->create([
            'start_date' => '2027-01-01 10:00:00',
            'end_date' => '2027-01-01 11:00:00',
        ]);

        $this->getJson(route('agenda.items', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']))
            ->assertOk()
            ->assertJsonCount(0);
    }

    #[DataProvider('agendaItems')]
    public function test_items_tell_whether_they_are_a_church_service(string $agenda, string $title, bool $isService): void
    {
        AgendaItem::factory()->for(Agenda::factory()->state(['title' => $agenda]))->create([
            'title' => $title,
            'start_date' => '2026-12-06 10:00:00',
            'end_date' => '2026-12-06 11:30:00',
        ]);

        $this->getJson(route('agenda.items', ['start_date' => '2026-12-01', 'end_date' => '2026-12-31']))
            ->assertOk()
            ->assertJsonPath('0.title', $title)
            ->assertJsonPath('0.is_service', $isService);
    }

    public static function agendaItems(): array
    {
        return [
            'dienst in kerktijden' => ['Kerktijden', 'ds. A. Voorbeeld - Reguliere dienst', true],
            'dienst in erediensten' => ['Erediensten', 'Kand. B. Voorbeeld', true],
            'leesdienst' => ['Erediensten', 'Leesdienst', true],
            'vereniging in erediensten' => ['Erediensten', 'Jeugdvereniging 16+', false],
            'overige agenda' => ['Verenigingen', 'Vrouwenvereniging', false],
        ];
    }

    public function test_dates_are_required(): void
    {
        $this->getJson(route('agenda.items'))->assertUnprocessable();
    }
}
