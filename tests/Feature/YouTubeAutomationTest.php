<?php

namespace Tests\Feature;

use App\Filament\Resources\ServiceResource;
use App\Jobs\DownloadYouTubeVideo;
use App\Models\Agenda;
use App\Models\AgendaItem;
use App\Models\Page;
use App\Models\PageType;
use App\Models\Service;
use App\Models\User;
use App\Models\YouTubeVideo;
use App\Services\YouTubeOAuthService;
use App\Services\YouTubeService;
use Carbon\Carbon;
use Google\Client;
use Google\Service\YouTube;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class YouTubeAutomationTest extends TestCase
{
    use RefreshDatabase;

    private array $requests = [];

    protected function setUp(): void
    {
        parent::setUp();

        // .env.example staat op UTC, de site draait in Nederlandse tijd
        date_default_timezone_set('Europe/Amsterdam');
        config(['app.timezone' => 'Europe/Amsterdam']);
        Carbon::setTestNow('2027-01-07 12:00:00');
        config(['youtube.automation' => [
            'enabled' => true,
            'days_before' => 3,
            'hours_public_after' => 2,
            'audio_wait_hours' => 4,
            'visibility_after' => 'private',
            'stream_id' => null,
        ]]);
    }

    private function service(string $title, string $start, array $attributes = [], string $agenda = 'Kerktijden'): Service
    {
        $start = Carbon::parse($start);

        return Service::factory()->create($attributes + [
            'agenda_item_id' => AgendaItem::factory()->create([
                'agenda_id' => Agenda::firstWhere('title', $agenda)?->id ?? Agenda::factory()->create(['title' => $agenda])->id,
                'title' => $title,
                'start_date' => $start,
                'end_date' => $start->copy()->addMinutes(90),
            ])->id,
            'pastor' => 'ds. W. Kos',
            'youtube_url' => null,
        ]);
    }

    /**
     * Echte YouTubeService op nagebootste antwoorden van Google.
     */
    private function fakeYouTube(array ...$responses): void
    {
        $handler = HandlerStack::create(new MockHandler(array_map(
            fn (array $body) => new Response(200, ['Content-Type' => 'application/json'], json_encode($body)),
            $responses,
        )));
        $handler->push(Middleware::history($this->requests));

        $client = new Client;
        $client->setAccessToken(['access_token' => 'test', 'created' => time(), 'expires_in' => 3600]);
        $client->setHttpClient(new Guzzle(['handler' => $handler]));

        $this->mock(YouTubeOAuthService::class, function (MockInterface $mock) use ($client) {
            $mock->shouldReceive('hasValidCredentials')->andReturnTrue();
            $mock->shouldReceive('getAuthenticatedYouTubeService')->andReturn(new YouTube($client));
        });
    }

    private function body(int $request): array
    {
        return json_decode((string) $this->requests[$request]['request']->getBody(), true);
    }

    private function broadcast(string $id, string $start, ?string $stream = 'stream-1'): array
    {
        return [
            'id' => $id,
            'snippet' => [
                'title' => 'Titel',
                'description' => "Voorganger: Ds. A. Ander\n\nCollecten:\nVia de app",
                'scheduledStartTime' => $start,
            ],
            'status' => ['privacyStatus' => 'public'],
            'contentDetails' => array_filter(['boundStreamId' => $stream]) + ['enableAutoStart' => true, 'enableAutoStop' => false],
        ];
    }

    private function videoStatus(string $visibility): array
    {
        return ['items' => [['id' => 'abcdefghijk', 'status' => [
            'privacyStatus' => $visibility, 'embeddable' => true, 'license' => 'creativeCommon', 'publicStatsViewable' => true,
        ]]]];
    }

    public function test_broadcast_is_created_and_linked_with_settings_of_the_previous_one(): void
    {
        $service = $this->service('ds. W. Kos - Reguliere dienst', '2027-01-10 10:00');
        $this->fakeYouTube(
            ['items' => [$this->broadcast('oldoldoldol', '2027-01-17T09:00:00Z')]],
            $this->broadcast('newnewnewne', '2027-01-10T09:00:00Z', null),
            [],
        );

        $this->artisan('youtube:create-broadcasts')->assertSuccessful();

        $this->assertCount(3, $this->requests);
        $insert = $this->body(1);
        $this->assertSame('Zondag 10-01-2027 10:00', $insert['snippet']['title']);
        $this->assertSame("Voorganger: Ds. W. Kos\n\nCollecten:\nVia de app", $insert['snippet']['description']);
        $this->assertSame('2027-01-10T10:00:00+01:00', $insert['snippet']['scheduledStartTime']);
        $this->assertSame('public', $insert['status']['privacyStatus']);
        $this->assertTrue($insert['contentDetails']['enableAutoStart']);
        $this->assertFalse($insert['contentDetails']['enableAutoStop']);
        $this->assertArrayNotHasKey('boundStreamId', $insert['contentDetails']);

        parse_str($this->requests[2]['request']->getUri()->getQuery(), $bind);
        $this->assertSame(['newnewnewne', 'stream-1'], [$bind['id'], $bind['streamId']]);

        $service->refresh();
        $this->assertSame('https://www.youtube.com/watch?v=newnewnewne', $service->youtube_url);
        $this->assertSame('newnewnewne', $service->youtubeVideo->youtube_id);
    }

    public function test_existing_broadcast_at_the_same_time_is_linked_instead_of_duplicated(): void
    {
        $service = $this->service('Reguliere dienst', '2027-01-10 10:00', ['youtube_url' => '']);
        $this->fakeYouTube(['items' => [$this->broadcast('oldoldoldol', '2027-01-10T09:00:00Z')]]);

        $this->artisan('youtube:create-broadcasts')->assertSuccessful();

        $this->assertCount(1, $this->requests);
        $this->assertSame('oldoldoldol', $service->refresh()->youtubeIdFromUrl());
    }

    #[DataProvider('itemsWithoutBroadcast')]
    public function test_no_broadcast_is_created_for(string $title, string $start, string $agenda, ?string $url = null): void
    {
        $this->service($title, $start, ['youtube_url' => $url], $agenda);
        $this->mock(YouTubeService::class)->shouldNotReceive('createBroadcast');

        $this->artisan('youtube:create-broadcasts')
            ->expectsOutput('Alle komende diensten hebben een YouTube-link.')
            ->assertSuccessful();
    }

    public static function itemsWithoutBroadcast(): array
    {
        return [
            'vereniging' => ['mannenvereniging', '2027-01-08 20:00', 'Agenda'],
            'vereniging in kerktijden' => ['Jeugdvereniging Het Kompas', '2027-01-08 20:00', 'Kerktijden'],
            'vereniging in erediensten' => ['Ds. W. Kos - Vrouwenvereniging', '2027-01-08 20:00', 'Erediensten'],
            'collectemunten' => ['Afhaalmoment collectemunten', '2027-01-09 10:00', 'Collectemunten'],
            'collectemunten in kerktijden' => ['Afhalen collectemunten', '2027-01-09 10:00', 'Kerktijden'],
            'catechisatie' => ['catechisatie', '2027-01-08 19:00', 'Agenda'],
            'meer dan 3 dagen vooraf' => ['Reguliere dienst', '2027-01-10 12:01', 'Kerktijden'],
            'dienst is al begonnen' => ['Reguliere dienst', '2027-01-07 11:00', 'Kerktijden'],
            'link al ingevuld' => ['Reguliere dienst', '2027-01-10 10:00', 'Kerktijden', 'https://youtube.com/live/abcdefghijk'],
        ];
    }

    #[DataProvider('pastors')]
    public function test_description_names_the_pastor_of_the_service(string $title, ?string $pastor, string $expected): void
    {
        $this->service($title, '2027-01-10 10:00', ['pastor' => $pastor]);
        $this->fakeYouTube(
            ['items' => [$this->broadcast('oldoldoldol', '2027-01-17T09:00:00Z')]],
            $this->broadcast('newnewnewne', '2027-01-10T09:00:00Z', null),
            [],
        );

        $this->artisan('youtube:create-broadcasts')->assertSuccessful();

        $this->assertSame($expected."Collecten:\nVia de app", $this->body(1)['snippet']['description']);
    }

    public static function pastors(): array
    {
        return [
            'van de dienst' => ['ds. W. Kos - Biddag', 'ds. H. Oussoren', "Voorganger: Ds. H. Oussoren\n\n"],
            'nog leeg bij de dienst' => ['kand. H. Pool - Reguliere dienst', '', "Voorganger: Kand. H. Pool\n\n"],
            'leesdienst' => ['Leesdienst - Reguliere dienst', 'Leesdienst', "Voorganger: Leesdienst\n\n"],
            'nog niet bekend' => ['Nog niet bekend - Reguliere dienst', 'Nog niet bekend', ''],
        ];
    }

    private function snippet(string $id, string $description): array
    {
        return ['id' => $id, 'snippet' => [
            'title' => 'Zondag 10-01-2027 10:00', 'categoryId' => '29', 'tags' => ['kerk'], 'description' => $description,
        ]];
    }

    public function test_changed_pastor_is_updated_in_the_description(): void
    {
        $url = fn (string $id) => ['youtube_url' => 'https://youtu.be/'.$id];
        $this->service('ds. H. Oussoren - Reguliere dienst', '2027-01-10 10:00', ['pastor' => 'ds. H. Oussoren'] + $url('abcdefghijk'));
        $this->service('ds. W. Kos - Reguliere dienst', '2027-01-10 18:30', $url('bbbbbbbbbbb'));
        // Geweest, onbekend, of een link die bij twee diensten staat
        $this->service('ds. W. Kos - Reguliere dienst', '2027-01-03 10:00', $url('ccccccccccc'));
        $this->service('Nog niet bekend', '2027-01-17 10:00', ['pastor' => 'Nog niet bekend'] + $url('ddddddddddd'));
        $this->service('ds. W. Kos', '2027-01-24 10:00', $url('eeeeeeeeeee'));
        $this->service('ds. A. Kos', '2027-01-24 18:30', $url('eeeeeeeeeee'));
        $this->fakeYouTube(['items' => [
            $this->snippet('abcdefghijk', "Voorganger: Ds. W. Kos\n\nCollecten:\nVia de app"),
            $this->snippet('bbbbbbbbbbb', "Voorganger: Ds. W. Kos\n\nCollecten:\nVia de app"),
        ]], []);

        $this->artisan('youtube:update-pastors')->assertSuccessful();

        parse_str($this->requests[0]['request']->getUri()->getQuery(), $list);
        $this->assertSame('abcdefghijk,bbbbbbbbbbb', $list['id']);
        $this->assertCount(2, $this->requests);
        $this->assertSame('abcdefghijk', $this->body(1)['id']);
        $this->assertEquals([
            'title' => 'Zondag 10-01-2027 10:00',
            'categoryId' => '29',
            'tags' => ['kerk'],
            'description' => "Voorganger: Ds. H. Oussoren\n\nCollecten:\nVia de app",
        ], $this->body(1)['snippet']);
    }

    public function test_dry_run_does_not_update_the_pastor(): void
    {
        $this->service('ds. W. Kos', '2027-01-10 10:00', ['youtube_url' => 'https://youtu.be/abcdefghijk']);
        $this->fakeYouTube(['items' => [$this->snippet('abcdefghijk', "Voorganger: \n\nCollecten:")]]);

        $this->artisan('youtube:update-pastors --dry-run')
            ->expectsOutputToContain('geen voorganger wordt Ds. W. Kos')
            ->assertSuccessful();

        $this->assertCount(1, $this->requests);
    }

    public function test_funeral_broadcast_is_created_unlisted(): void
    {
        $this->service('Rouwdienst mevr. Jansen', '2027-01-08 11:00', ['pastor' => 'Rouwdienst mevr. Jansen'], 'Erediensten');
        $this->fakeYouTube(
            ['items' => [$this->broadcast('oldoldoldol', '2027-01-17T09:00:00Z')]],
            $this->broadcast('newnewnewne', '2027-01-08T10:00:00Z', null),
            [],
        );

        $this->artisan('youtube:create-broadcasts')->assertSuccessful();

        $this->assertSame('unlisted', $this->body(1)['status']['privacyStatus']);
        $this->assertSame("Collecten:\nVia de app", $this->body(1)['snippet']['description']);
    }

    public function test_nothing_is_created_without_a_stream(): void
    {
        $this->service('Reguliere dienst', '2027-01-10 10:00');
        $this->fakeYouTube(['items' => []], ['items' => []]);

        $this->artisan('youtube:create-broadcasts')->assertFailed();

        $this->assertCount(2, $this->requests);
    }

    public function test_dry_run_changes_nothing(): void
    {
        $new = $this->service('Reguliere dienst', '2027-01-10 10:00');
        $past = $this->service('Reguliere dienst', '2027-01-05 10:00', ['youtube_url' => 'https://youtu.be/abcdefghijk']);
        $this->fakeYouTube(['items' => [$this->broadcast('oldoldoldol', '2027-01-17T09:00:00Z')]], $this->videoStatus('public'));

        $this->artisan('youtube:create-broadcasts --dry-run')->assertSuccessful();
        $this->artisan('youtube:update-visibility --dry-run')
            ->expectsOutput('05-01-2027 10:00 (abcdefghijk): public wordt private')
            ->assertSuccessful();

        $this->assertCount(2, $this->requests);
        $this->assertNull($new->refresh()->youtube_url);
        $this->assertNull($past->refresh()->youtube_visibility_applied);
    }

    public function test_video_becomes_private_once_and_keeps_other_properties(): void
    {
        $service = $this->service('Reguliere dienst', '2027-01-07 08:00', ['youtube_url' => 'https://youtube.com/live/abcdefghijk?feature=share']);
        $video = YouTubeVideo::create(['youtube_id' => 'abcdefghijk', 'url' => 'x', 'title' => 'x']);
        $service->update(['youtube_video_id' => $video->id]);
        $this->fakeYouTube($this->videoStatus('public'), $this->videoStatus('public'), []);

        // De dienst eindigde om 09:30
        Carbon::setTestNow('2027-01-07 11:29:00');
        $this->assertSame('public', $service->desiredYoutubeVisibility());
        Carbon::setTestNow('2027-01-07 11:31:00');

        // Eerst moet de audio er zijn
        $this->artisan('youtube:update-visibility')->assertSuccessful();
        $this->assertCount(0, $this->requests);
        $video->update(['download_status' => 'completed', 'audio_file_path' => 'audio/abcdefghijk.mp3']);

        $this->artisan('youtube:update-visibility')->assertSuccessful();

        $this->assertSame(
            ['embeddable' => true, 'license' => 'creativeCommon', 'privacyStatus' => 'private', 'publicStatsViewable' => true],
            collect($this->body(2)['status'])->sortKeys()->all(),
        );
        $this->assertSame('private', $service->refresh()->youtube_visibility_applied);
        $this->assertTrue((bool) YouTubeVideo::sole()->is_hidden);

        // Een wijziging in YouTube Studio wordt daarna niet teruggedraaid
        $this->artisan('youtube:update-visibility')->assertSuccessful();
        $this->assertCount(3, $this->requests);
    }

    public function test_service_outside_the_archive_becomes_private_without_audio(): void
    {
        Exceptions::fake();
        $this->service('Bezinningsuur', '2027-01-07 04:00', ['youtube_url' => 'https://youtu.be/abcdefghijk']);
        $this->fakeYouTube($this->videoStatus('public'), $this->videoStatus('public'), []);

        Carbon::setTestNow('2027-01-07 07:31:00');
        $this->artisan('youtube:update-visibility')->assertSuccessful();

        $this->assertSame('private', $this->body(2)['status']['privacyStatus']);
        Exceptions::assertNothingReported();
    }

    public function test_video_becomes_private_without_audio_after_the_deadline(): void
    {
        Exceptions::fake();
        $this->service('Reguliere dienst', '2027-01-07 04:00', ['youtube_url' => 'https://youtu.be/abcdefghijk']);
        $this->fakeYouTube($this->videoStatus('public'), $this->videoStatus('public'), []);

        Carbon::setTestNow('2027-01-07 11:29:00');
        $this->artisan('youtube:update-visibility')->assertSuccessful();
        $this->assertCount(0, $this->requests);

        Carbon::setTestNow('2027-01-07 11:31:00');
        $this->artisan('youtube:update-visibility')->assertSuccessful();
        $this->assertSame('private', $this->body(2)['status']['privacyStatus']);
        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_audio_is_fetched_after_the_service_and_linked_in_the_archive(): void
    {
        Queue::fake();
        $service = $this->service('Reguliere dienst', '2027-01-07 10:00', ['youtube_url' => 'https://youtu.be/abcdefghijk']);
        $this->service('Rouwdienst dhr. Jansen', '2027-01-07 09:00', ['youtube_url' => 'https://youtu.be/bbbbbbbbbbb'], 'Erediensten');
        $this->service('Reguliere dienst', '2027-01-07 08:00', ['youtube_url' => 'https://youtu.be/ccccccccccc', 'youtube_visibility' => 'private']);

        Carbon::setTestNow('2027-01-07 11:29:00');
        $this->artisan('youtube:download-audio')->assertSuccessful();
        Queue::assertNothingPushed();

        Carbon::setTestNow('2027-01-07 11:31:00');
        $this->artisan('youtube:download-audio')->assertSuccessful();
        Queue::assertPushedOn('media', DownloadYouTubeVideo::class);
        Queue::assertPushedTimes(DownloadYouTubeVideo::class, 1);

        $this->assertSame('abcdefghijk', $service->refresh()->youtubeVideo->youtube_id);
    }

    public function test_only_the_mp3_is_kept(): void
    {
        Storage::fake('local');
        Storage::fake('youtube');
        $video = YouTubeVideo::create(['youtube_id' => '-bcdefghijk', 'url' => 'https://www.youtube.com/watch?v=-bcdefghijk', 'title' => 'x']);
        $service = $this->service('Reguliere dienst', '2027-01-07 08:00', ['youtube_video_id' => $video->id]);
        Process::fake(function (PendingProcess $process) {
            $output = $process->command[array_search('--output', $process->command) + 1];
            file_put_contents(str_replace('%(ext)s', 'mp3', $output), 'mp3-inhoud');
            file_put_contents(str_replace('%(ext)s', 'mp4', $output), 'video');

            return Process::result();
        });

        (new DownloadYouTubeVideo($video))->handle();

        $this->assertSame(['audio/2027-01-07_08-00_ds-w-kos.mp3'], Storage::disk('youtube')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame('audio/2027-01-07_08-00_ds-w-kos.mp3', $video->refresh()->audio_file_path);
        $this->assertNull($video->video_file_path);
        $this->assertTrue($video->hasAudio());
        $this->assertSame('mp3-inhoud', Storage::disk('youtube')->get($video->audio_file_path));

        // De browser speelt de audio af, en kan doorspoelen
        $response = $this->get(route('audio.stream', $service), ['Range' => 'bytes=4-9'])->assertStatus(206);
        $this->assertSame('bytes 4-9/10', $response->headers->get('Content-Range'));
        $this->assertStringStartsWith('inline', $response->headers->get('Content-Disposition'));

        config(['filesystems.disks.youtube.driver' => 's3']);
        $location = $this->get(route('audio.stream', $service))->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('2027-01-07_08-00_ds-w-kos.mp3', $location);
    }

    public function test_audio_file_is_named_after_the_service(): void
    {
        $video = fn (string $id) => YouTubeVideo::create(['youtube_id' => $id, 'url' => 'x', 'title' => 'x']);
        [$first, $second, $loose] = [$video('aaaaaaaaaaa'), $video('bbbbbbbbbbb'), $video('ccccccccccc')];
        $this->service('ds. M. van Sligtenhorst - Reguliere dienst', '2026-12-27 18:30', ['youtube_video_id' => $first->id, 'pastor' => 'ds. M. van Sligtenhorst']);
        $this->service('ds. M. van Sligtenhorst - Reguliere dienst', '2026-12-27 18:30', ['youtube_video_id' => $second->id, 'pastor' => '']);

        $this->assertSame('audio/2026-12-27_18-30_ds-m-van-sligtenhorst.mp3', $first->newAudioPath());
        $this->assertSame('audio/2026-12-27_18-30_ds-m-van-sligtenhorst.mp3', $second->newAudioPath());
        $this->assertSame('audio/ccccccccccc.mp3', $loose->newAudioPath());

        $first->update(['audio_file_path' => $first->newAudioPath()]);
        $this->assertSame('audio/2026-12-27_18-30_ds-m-van-sligtenhorst_bbbbbbbbbbb.mp3', $second->newAudioPath());
    }

    public function test_visitor_can_start_a_download_from_the_archive(): void
    {
        Queue::fake();
        $service = $this->service('Reguliere dienst', '2027-01-03 10:00', ['youtube_video_id' => $this->privateVideo()->id]);

        $this->postJson(route('audio.request', $service))->assertOk();
        $this->assertTrue($service->youtubeVideo->refresh()->isDownloading());
        // Loopt al, en na een mislukte download niet meteen opnieuw
        $this->postJson(route('audio.request', $service))->assertOk();
        $service->youtubeVideo->update(['download_status' => 'failed']);
        $this->postJson(route('audio.request', $service))->assertTooManyRequests();
        Queue::assertPushedTimes(DownloadYouTubeVideo::class, 1);

        $this->actingAs(User::factory()->create(['role' => 'admin']))->postJson(route('audio.request', $service))->assertOk();
        $this->assertTrue($service->youtubeVideo->refresh()->isDownloading());
    }

    public function test_visitor_cannot_request_audio_of_upcoming_and_restricted_services(): void
    {
        Queue::fake();
        $video = ['youtube_video_id' => $this->privateVideo()->id];
        $funeral = $this->service('Rouwdienst mevr. Jansen', '2027-01-03 10:00', $video, 'Erediensten');

        foreach ([
            $funeral,
            $this->service('Reguliere dienst', '2027-01-03 10:00', $video + ['youtube_visibility' => 'private']),
            $this->service('Reguliere dienst', '2027-01-10 10:00', $video),
            $this->service('Reguliere dienst', '2027-01-03 18:30'),
        ] as $service) {
            $this->postJson(route('audio.request', $service))->assertNotFound();
        }
        Queue::assertNothingPushed();

        // Ook niet door een beheerder
        $this->actingAs(User::factory()->create(['role' => 'admin']))->postJson(route('audio.request', $funeral))->assertNotFound();
    }

    #[DataProvider('excludedFromArchive')]
    public function test_service_is_never_in_the_archive(string $title, string $pastor, string $videoTitle): void
    {
        $video = YouTubeVideo::create(['youtube_id' => 'abcdefghijk', 'url' => 'x', 'title' => $videoTitle, 'download_status' => 'completed', 'audio_file_path' => 'audio/x.mp3']);
        $service = $this->service($title, '2027-01-07 08:00', ['youtube_video_id' => $video->id, 'pastor' => $pastor]);
        $regular = $this->service('ds. W. Kos', '2027-01-03 10:00', ['pastor' => '', 'youtube_video_id' => YouTubeVideo::create(['youtube_id' => 'bbbbbbbbbbb', 'url' => 'x', 'title' => 'x'])->id]);

        $this->assertSame([$regular->id], Service::inArchive()->pluck('services.id')->all());
        $this->assertFalse($service->awaitsAudio());
        $this->get(route('audio.stream', $service))->assertNotFound();
    }

    public static function excludedFromArchive(): array
    {
        return [
            'huwelijk' => ['Huwelijksdienst van Dijke - Timmerman', '', 'x'],
            'rouw' => ['ROUWDIENST mevr. Jansen', '', 'x'],
            'bezinningsuur' => ['bezinningsuur HA', 'ds. W. Kos', 'x'],
            'vereniging' => ['Lezing vrouwenvereniging', '', 'x'],
            'catechisatie' => ['Opening catechisatieseizoen', '', 'x'],
            'instroomcatechese' => ['Instroomcatechese', '', 'x'],
            'psalmzangavond' => ['Psalmzangavond PZC', '', 'x'],
            'alleen bij de voorganger' => ['Dienst', 'Rouwdienst dhr Jansen', 'x'],
            'alleen in de videotitel' => ['Avondmaalsbijeenkomst', 'ds. W. Kos', 'Bezinningsuur Heilig Avondmaal'],
        ];
    }

    public function test_audio_is_shown_in_the_archive(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Het archief gebruikt datumfuncties van MySQL.');
        }

        $video = YouTubeVideo::create(['youtube_id' => 'abcdefghijk', 'url' => 'x', 'title' => 'x', 'download_status' => 'completed', 'audio_file_path' => 'audio/abcdefghijk.mp3']);
        $service = $this->service('Reguliere dienst', '2027-01-07 08:00', ['youtube_video_id' => $video->id, 'liturgy' => '<p>Psalm 150</p>']);
        $type = PageType::create(['name' => 'archive']);
        Page::create(['page_type_id' => $type->id, 'title' => 'Prekenarchief', 'slug' => 'prekenarchief', 'is_active' => true]);
        $this->get('/prekenarchief')->assertInertia(fn (Assert $page) => $page
            ->component('Page/Archive')
            ->where('services.0.id', $service->id)
            ->where('services.0.youtube_video.has_audio', true)
            ->missing('services.0.youtube_video.url')
            ->where('services.0.liturgy', '<p>Psalm 150</p>')
            ->where('services.0.can_request_audio', false));

        $older = $this->service('Reguliere dienst', '2025-01-05 10:00', ['youtube_video_id' => $video->id, 'liturgy' => '<p>Schriftlezing: Lukas 2</p>']);
        $this->get('/prekenarchief?zoek=lucas+2')->assertInertia(fn (Assert $page) => $page
            ->has('services', 1)
            ->where('services.0.id', $older->id)
            ->where('filters.search', 'lucas 2'));
    }

    private function privateVideo(array $attributes = []): YouTubeVideo
    {
        Storage::fake('local');
        Storage::fake('youtube');
        Sleep::fake();
        config(['youtube.cookies_path' => null]);

        return YouTubeVideo::create($attributes + ['youtube_id' => 'abcdefghijk', 'url' => 'x', 'title' => 'x', 'is_hidden' => true]);
    }

    /** Zichtbaarheden die naar YouTube zijn gestuurd, in volgorde */
    private function appliedVisibilities(): array
    {
        return collect($this->requests)
            ->filter(fn (array $request) => $request['request']->getMethod() === 'PUT')
            ->map(fn (array $request) => json_decode((string) $request['request']->getBody(), true)['status']['privacyStatus'])
            ->values()
            ->all();
    }

    public function test_private_video_is_unlisted_only_during_the_download(): void
    {
        $video = $this->privateVideo();
        $this->fakeYouTube($this->videoStatus('private'), $this->videoStatus('private'), [], $this->videoStatus('unlisted'), []);
        $attempts = 0;
        Process::fake(function (PendingProcess $process) use (&$attempts, $video) {
            $this->assertSame(['unlisted'], $this->appliedVisibilities());
            $this->assertNotNull($video->fresh()->unlisted_since);

            // De eerste keren ziet yt-dlp de wijziging nog niet
            if (++$attempts <= 2) {
                return Process::result(errorOutput: ['', 'ERROR: Private video.', 'ERROR: This video is not available'][$attempts], exitCode: 1);
            }

            $output = $process->command[array_search('--output', $process->command) + 1];
            file_put_contents(str_replace('%(ext)s', 'mp3', $output), 'mp3-inhoud');

            return Process::result();
        });

        (new DownloadYouTubeVideo($video))->handle();

        $this->assertSame(3, $attempts);
        $this->assertSame(['unlisted', 'private'], $this->appliedVisibilities());
        $this->assertTrue($video->refresh()->hasAudio());
        $this->assertNull($video->unlisted_since);
    }

    public function test_private_video_becomes_private_again_when_the_download_fails(): void
    {
        $video = $this->privateVideo();
        $this->fakeYouTube($this->videoStatus('private'), $this->videoStatus('private'), [], $this->videoStatus('unlisted'), []);
        Process::fake(fn () => Process::result(errorOutput: 'ERROR: kapot', exitCode: 1));

        try {
            (new DownloadYouTubeVideo($video))->handle();
            $this->fail('Er had een fout moeten komen.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('kapot', $e->getMessage());
        }

        $this->assertSame(['unlisted', 'private'], $this->appliedVisibilities());
        $this->assertNull($video->refresh()->unlisted_since);
    }

    public function test_visibility_of_a_public_video_is_not_changed_for_a_download(): void
    {
        $video = $this->privateVideo(['is_hidden' => false]);
        $this->fakeYouTube($this->videoStatus('public'));
        Process::fake(fn () => Process::result(errorOutput: 'ERROR: kapot', exitCode: 1));

        rescue(fn () => (new DownloadYouTubeVideo($video))->handle(), report: false);

        $this->assertSame([], $this->appliedVisibilities());
        $this->assertCount(1, $this->requests);
    }

    public function test_video_of_an_interrupted_download_becomes_private_again(): void
    {
        $video = $this->privateVideo(['download_status' => 'processing', 'unlisted_since' => now()->subMinutes(30)]);
        $this->fakeYouTube($this->videoStatus('unlisted'), []);

        // De download kan nog lopen
        $this->artisan('youtube:restore-private')->assertSuccessful();
        $this->assertSame([], $this->appliedVisibilities());

        $this->travel(1)->hours();
        $this->artisan('youtube:restore-private')->assertSuccessful();

        $this->assertSame(['private'], $this->appliedVisibilities());
        $this->assertNull($video->refresh()->unlisted_since);
    }

    public function test_recording_that_is_not_ready_is_not_marked_as_completed(): void
    {
        Storage::fake('local');
        Process::fake();
        $video = YouTubeVideo::create(['youtube_id' => 'abcdefghijk', 'url' => 'x', 'title' => 'x']);

        try {
            (new DownloadYouTubeVideo($video))->handle();
            $this->fail('Er had een fout moeten komen.');
        } catch (RuntimeException) {
            $this->assertFalse($video->refresh()->hasAudio());
        }
    }

    public function test_video_becomes_public_before_the_service(): void
    {
        $this->service('Reguliere dienst', '2027-01-10 10:00', ['youtube_url' => 'https://youtu.be/abcdefghijk']);
        $this->fakeYouTube($this->videoStatus('private'), $this->videoStatus('private'), []);

        $this->artisan('youtube:update-visibility')->assertSuccessful();

        $this->assertSame('public', $this->body(2)['status']['privacyStatus']);
    }

    public function test_shared_link_stays_public_until_the_last_service(): void
    {
        $url = ['youtube_url' => 'https://youtu.be/abcdefghijk'];
        $this->service('Reguliere dienst', '2027-01-05 10:00', $url);
        $this->service('Reguliere dienst', '2027-01-07 18:30', $url);
        $this->fakeYouTube($this->videoStatus('public'));

        $this->artisan('youtube:update-visibility')->assertSuccessful();

        $this->assertCount(1, $this->requests);
    }

    public function test_old_and_family_services_are_left_alone_but_a_manual_choice_wins(): void
    {
        $this->service('Reguliere dienst', '2026-12-20 10:00', ['youtube_url' => 'https://youtu.be/aaaaaaaaaaa']);
        $family = $this->service('Rouwdienst dhr. Jansen', '2027-01-05 10:00', ['youtube_url' => 'https://youtu.be/abcdefghijk'], 'Erediensten');
        $this->fakeYouTube($this->videoStatus('unlisted'), $this->videoStatus('unlisted'), []);

        $this->artisan('youtube:update-visibility')->assertSuccessful();
        $this->assertCount(0, $this->requests);

        $family->update(['youtube_visibility' => 'private']);
        $this->artisan('youtube:update-visibility')->assertSuccessful();
        $this->assertSame('private', $this->body(2)['status']['privacyStatus']);
    }

    public function test_commands_can_be_limited_to_one_service(): void
    {
        $url = fn (string $id) => ['youtube_url' => 'https://youtu.be/'.$id, 'youtube_visibility' => 'private'];
        $this->service('Reguliere dienst', '2027-01-08 10:00');
        $this->service('Reguliere dienst', '2027-01-08 18:30', $url('aaaaaaaaaaa'));
        $test = $this->service('Reguliere dienst', '2027-01-09 10:00', $url('abcdefghijk'));
        $this->fakeYouTube($this->videoStatus('private'));

        $this->artisan("youtube:create-broadcasts --service={$test->id}")->assertSuccessful();
        $this->artisan("youtube:update-visibility --service={$test->id}")->assertSuccessful();

        $this->assertCount(1, $this->requests);
        $this->assertSame([$test->id], Service::whereNotNull('youtube_visibility_applied')->pluck('id')->all());
    }

    public function test_new_link_resets_the_applied_visibility(): void
    {
        $service = $this->service('Reguliere dienst', '2027-01-10 10:00', ['youtube_url' => 'a', 'youtube_visibility_applied' => 'public']);

        $service->update(['youtube_url' => 'b']);

        $this->assertNull($service->refresh()->youtube_visibility_applied);
    }

    #[DataProvider('urls')]
    public function test_video_id_is_read_from_url(?string $url, ?string $id): void
    {
        $this->assertSame($id, (new Service(['youtube_url' => $url]))->youtubeIdFromUrl());
    }

    public static function urls(): array
    {
        return [
            ['https://youtube.com/live/-NYgE5dQwXY?feature=share', '-NYgE5dQwXY'],
            ['https://www.youtube.com/watch?v=0Aw-EiqBFY0&t=3', '0Aw-EiqBFY0'],
            ['https://www.youtube.com/watch?app=desktop&v=0Aw-EiqBFY0', '0Aw-EiqBFY0'],
            ['https://youtu.be/0Aw-EiqBFY0', '0Aw-EiqBFY0'],
            ['https://www.youtube.com/@hhg_rijssen', null],
            [null, null],
        ];
    }

    public function test_only_admins_with_a_matching_state_can_connect(): void
    {
        $this->get(route('youtube.oauth.callback', ['code' => 'x']))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'koster']))->get(route('youtube.oauth.redirect'))->assertForbidden();

        $youtube = $this->mock(YouTubeService::class);
        $youtube->shouldReceive('getAuthorizationUrl')->once()->andReturn('https://accounts.google.com/x');
        $youtube->shouldReceive('completeOAuthFlow')->once()->with('good')->andReturn([]);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('youtube.oauth.callback', ['code' => 'bad']))->assertForbidden();
        $this->get(route('youtube.oauth.redirect'))->assertRedirect('https://accounts.google.com/x');
        $this->get(route('youtube.oauth.callback', ['code' => 'good', 'state' => session('youtube_oauth_state')]))
            ->assertRedirect(ServiceResource::getUrl('index', panel: 'admin'));
    }

    public function test_authorization_url_asks_for_a_refresh_token(): void
    {
        parse_str(parse_url(app(YouTubeOAuthService::class)->getAuthorizationUrl('abc'), PHP_URL_QUERY), $query);

        $this->assertSame(['offline', 'consent', 'abc'], [$query['access_type'], $query['prompt'], $query['state']]);
    }

    public function test_admin_pages_render(): void
    {
        $service = $this->service('Reguliere dienst', '2027-01-10 10:00');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(ServiceResource::getUrl('index', panel: 'admin'))->assertOk()->assertSee('YouTube koppelen');
        $this->get(ServiceResource::getUrl('edit', ['record' => $service], panel: 'admin'))->assertOk()->assertSee('Zichtbaarheid op YouTube');
    }
}
