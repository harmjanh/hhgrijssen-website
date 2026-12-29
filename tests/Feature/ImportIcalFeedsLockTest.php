<?php

namespace Tests\Feature;

use App\Filament\Resources\AgendaItemResource\Pages\EditAgendaItem;
use App\Models\Agenda;
use App\Models\AgendaItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ImportIcalFeedsLockTest extends TestCase
{
    use RefreshDatabase;

    private string $feed;

    private Agenda $agenda;

    protected function setUp(): void
    {
        parent::setUp();

        // De feed bevat een dienst op 3 januari 2027
        $this->travelTo('2026-12-01 12:00:00');

        $this->feed = tempnam(sys_get_temp_dir(), 'ical');
        $this->writeFeed('dienst-1');
        $this->agenda = Agenda::factory()->create(['title' => 'Kerktijden', 'ical_url' => $this->feed]);
        $this->sync();
    }

    protected function tearDown(): void
    {
        unlink($this->feed);

        parent::tearDown();
    }

    public function test_manual_changes_are_overwritten_by_default(): void
    {
        $item = AgendaItem::sole();
        $item->update(['title' => 'Eigen titel']);

        $this->sync();

        $this->assertSame('Ds. Jansen', $item->refresh()->title);
    }

    public function test_manual_changes_are_kept_when_locked(): void
    {
        $item = AgendaItem::sole();
        $item->update(['title' => 'Eigen titel', 'sync_locked' => true]);

        $this->sync();

        $this->assertSame('Eigen titel', AgendaItem::sole()->title);
    }

    public function test_changed_start_date_is_kept_without_duplicate_and_restored_after_unlocking(): void
    {
        $item = AgendaItem::sole();
        $original = $item->start_date->copy();
        $item->update(['start_date' => $original->copy()->addHour(), 'sync_locked' => true]);

        $this->sync();
        $this->assertTrue(AgendaItem::sole()->start_date->equalTo($original->copy()->addHour()));

        $item->refresh()->update(['sync_locked' => false]);
        $this->sync();

        $restored = AgendaItem::sole();
        $this->assertSame($item->id, $restored->id);
        $this->assertTrue($restored->start_date->equalTo($original));
        $this->assertNull($restored->feed_start_date);
    }

    public function test_only_unlocked_items_are_deleted_when_missing_from_the_feed(): void
    {
        $item = AgendaItem::sole();
        $item->update(['sync_locked' => true]);
        $this->writeFeed('dienst-2');

        $this->sync();
        $this->assertModelExists($item);

        $item->update(['sync_locked' => false]);
        $this->sync();
        $this->assertModelMissing($item);
    }

    public function test_past_services_are_kept_when_the_feed_no_longer_contains_them(): void
    {
        $item = AgendaItem::sole();
        $service = Service::factory()->create(['agenda_item_id' => $item->id, 'liturgy' => 'Psalm 100']);
        $this->writeFeed('dienst-2');

        $this->travelTo('2027-03-10 12:00:00');
        $this->sync();

        $this->assertModelExists($item);
        $this->assertSame('Psalm 100', $service->fresh()?->liturgy);
    }

    public function test_admin_can_lock_an_item_in_filament(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $item = AgendaItem::sole();

        Livewire::test(EditAgendaItem::class, ['record' => $item->id])
            ->assertFormSet(['sync_locked' => false])
            ->fillForm(['title' => 'Eigen titel', 'sync_locked' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->sync();

        $item->refresh();
        $this->assertTrue($item->sync_locked);
        $this->assertSame('Eigen titel', $item->title);
    }

    private function sync(): void
    {
        $this->artisan('import:ical-feeds')->assertSuccessful();
    }

    private function writeFeed(string $uid): void
    {
        file_put_contents($this->feed, implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Test//NL',
            'BEGIN:VEVENT',
            "UID:{$uid}",
            'DTSTAMP:20260101T000000Z',
            'DTSTART:20270103T090000Z',
            'DTEND:20270103T103000Z',
            'SUMMARY:Ds. Jansen',
            'DESCRIPTION:Eredienst',
            'LOCATION:Rijssen',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]));
    }
}
