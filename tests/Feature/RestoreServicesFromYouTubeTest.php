<?php

namespace Tests\Feature;

use App\Models\Agenda;
use App\Models\AgendaItem;
use App\Models\Service;
use App\Models\YouTubeVideo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RestoreServicesFromYouTubeTest extends TestCase
{
    use RefreshDatabase;

    private Agenda $agenda;

    protected function setUp(): void
    {
        parent::setUp();

        date_default_timezone_set('Europe/Amsterdam');
        config(['app.timezone' => 'Europe/Amsterdam']);
        Carbon::setTestNow('2026-12-29 12:00:00');
        $this->agenda = Agenda::factory()->create(['title' => 'Kerktijden']);
    }

    private function video(string $id, string $title, ?string $description = "Voorganger: Ds. A. Kos\n\nCollecten:\nx"): YouTubeVideo
    {
        return YouTubeVideo::create(['youtube_id' => $id, 'url' => 'https://www.youtube.com/watch?v='.$id, 'title' => $title, 'description' => $description]);
    }

    private function item(string $title, string $start): AgendaItem
    {
        return AgendaItem::factory()->create([
            'agenda_id' => $this->agenda->id,
            'title' => $title,
            'start_date' => Carbon::parse($start),
            'end_date' => Carbon::parse($start)->addMinutes(90),
        ]);
    }

    public function test_missing_service_is_restored_once(): void
    {
        $video = $this->video('aaaaaaaaaaa', 'Zondag 04-01-2026 10:00');

        $this->artisan('youtube:restore-services --force')->assertSuccessful();
        $this->artisan('youtube:restore-services --force')->assertSuccessful();

        $service = Service::with('agendaItem')->sole();
        $this->assertSame($video->id, $service->youtube_video_id);
        $this->assertSame('Ds. A. Kos', $service->pastor);
        $this->assertNull($service->youtube_url);
        $this->assertSame('Ds. A. Kos', $service->agendaItem->title);
        $this->assertSame($this->agenda->id, $service->agendaItem->agenda_id);
        $this->assertSame('2026-01-04 10:00', $service->agendaItem->start_date->format('Y-m-d H:i'));
        $this->assertSame('2026-01-04 11:30', $service->agendaItem->end_date->format('Y-m-d H:i'));
    }

    public function test_nothing_is_added_without_confirmation(): void
    {
        $this->video('aaaaaaaaaaa', 'Zondag 04-01-2026 10:00');

        $this->artisan('youtube:restore-services --dry-run')->assertSuccessful();
        $this->artisan('youtube:restore-services')
            ->expectsConfirmation('Deze 1 diensten toevoegen?', 'no')
            ->assertSuccessful();

        $this->assertSame(0, AgendaItem::count());
    }

    #[DataProvider('videosThatAreNotRestored')]
    public function test_other_videos_are_not_restored(string $title, ?string $description = 'Voorganger: Ds. A. Kos'): void
    {
        $this->video('aaaaaaaaaaa', $title, $description);

        $this->artisan('youtube:restore-services --force')->assertSuccessful();

        $this->assertSame(0, Service::count());
    }

    public static function videosThatAreNotRestored(): array
    {
        return [
            'zonder datum' => ['test'],
            'zonder voorganger' => ['Woensdag 21-01-2026 19:30 - Instroom catechese', ''],
            'verkeerde weekdag' => ['Zondag 03-01-2026 10:00'],
            'onmogelijke datum' => ['Zondag 31-02-2026 10:00'],
            'nog niet geweest' => ['Zondag 03-01-2027 10:00'],
            'voor de begindatum' => ['Zondag 28-12-2025 10:00'],
        ];
    }

    public function test_existing_services_are_left_alone(): void
    {
        $linked = $this->video('aaaaaaaaaaa', 'Zondag 04-01-2026 10:00');
        Service::factory()->create(['agenda_item_id' => $this->item('Ds. W. Kos', '2026-02-01 10:00')->id, 'youtube_video_id' => $linked->id]);
        $this->item('Ds. W. Kos', '2026-01-11 09:30');
        $this->video('bbbbbbbbbbb', 'Zondag 11-01-2026 10:00');

        $this->artisan('youtube:restore-services --force')->assertSuccessful();

        $this->assertSame(1, Service::count());
        $this->assertSame(2, AgendaItem::count());
    }

    public function test_two_videos_for_the_same_moment_are_reported(): void
    {
        $this->video('aaaaaaaaaaa', 'Zondag 04-01-2026 10:00');
        $this->video('bbbbbbbbbbb', 'Zondag 04-01-2026 10:00');

        $this->artisan('youtube:restore-services --force')
            ->expectsOutputToContain('meer video\'s voor hetzelfde moment')
            ->assertSuccessful();

        $this->assertSame(0, Service::count());
    }
}
