<?php

namespace Tests\Feature;

use App\Models\AgendaItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_dates_are_required(): void
    {
        $this->getJson(route('agenda.items'))->assertUnprocessable();
    }
}
