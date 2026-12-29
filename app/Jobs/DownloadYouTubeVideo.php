<?php

namespace App\Jobs;

use App\Models\YouTubeVideo;
use App\Services\YouTubeService;
use Exception;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Haalt de audio van een YouTube-video op en bewaart die als mp3 voor het prekenarchief.
 * De video zelf bewaren we niet; die blijft op YouTube staan.
 */
class DownloadYouTubeVideo implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    private const PROCESS_TIMEOUT = 3600;

    public int $tries = 1;

    // Hoger dan PROCESS_TIMEOUT en lager dan retry_after van de verbinding 'media'
    public int $timeout = 3900;

    public int $uniqueFor = 4200;

    public function __construct(public YouTubeVideo $video)
    {
        $this->onConnection('media');
        $this->onQueue('media');
    }

    public function uniqueId(): string
    {
        return (string) $this->video->id;
    }

    public function handle(): void
    {
        $this->video->refresh();

        if ($this->video->hasAudio()) {
            return;
        }

        $this->video->update(['download_status' => 'processing']);

        $directory = Storage::disk('local')->path('youtube-temp/'.$this->video->id);
        File::deleteDirectory($directory);
        File::ensureDirectoryExists($directory);

        try {
            $path = $this->store($this->downloadWhileAccessible($directory));
        } finally {
            // Ook een half gedownloade video opruimen
            File::deleteDirectory($directory);
        }

        $this->video->update([
            'download_status' => 'completed',
            'audio_file_path' => $path,
            'downloaded_at' => now(),
        ]);

        Log::info("Audio van YouTube-video {$this->video->youtube_id} opgeslagen als {$path}");
    }

    /**
     * yt-dlp kan niet bij een privévideo. Die zetten we alleen tijdens de download op verborgen.
     */
    private function downloadWhileAccessible(string $directory): string
    {
        if (! $this->needsUnlisting()) {
            return $this->download($directory);
        }

        try {
            app(YouTubeService::class)->startTemporaryUnlisting($this->video);

            return $this->download($directory);
        } finally {
            $this->makePrivateAgain();
        }
    }

    private function needsUnlisting(): bool
    {
        $youtube = app(YouTubeService::class);

        // Met cookies kan yt-dlp zelf bij privévideo's
        if (config('youtube.cookies_path') || $youtube->requiresAuthentication()) {
            return false;
        }

        // Nog verborgen door een eerdere, afgebroken download
        if ($this->video->unlisted_since) {
            return true;
        }

        try {
            return $youtube->getVisibility($this->video->youtube_id) === 'private';
        } catch (Exception $e) {
            // Een openbare video kunnen we ook zonder de API ophalen
            report($e);

            return false;
        }
    }

    /**
     * Lukt dit niet, dan probeert youtube:restore-private het elke tien minuten opnieuw.
     */
    private function makePrivateAgain(): void
    {
        try {
            retry(3, fn () => app(YouTubeService::class)->endTemporaryUnlisting($this->video), 5000);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * yt-dlp verwijdert het gedownloade bestand zelf nadat de mp3 is gemaakt.
     */
    private function download(string $directory): string
    {
        $command = [
            config('youtube.yt_dlp_path'),
            '--no-playlist',
            '--no-progress',
            // Tijdens de uitzending en de verwerking door YouTube is de opname niet compleet
            '--match-filters', 'live_status!=?is_live & live_status!=?post_live & live_status!=?is_upcoming',
            '--format', 'bestaudio/best',
            '--extract-audio',
            '--audio-format', 'mp3',
            '--audio-quality', '192K',
            '--output', $directory.'/audio.%(ext)s',
        ];

        if ($ffmpeg = config('youtube.ffmpeg_path')) {
            array_push($command, '--ffmpeg-location', $ffmpeg);
        }

        if ($cookies = config('youtube.cookies_path')) {
            array_push($command, '--cookies', $cookies);
        }

        // '--' omdat een video-id met een streepje kan beginnen
        array_push($command, '--', $this->video->url);

        $result = Process::timeout(self::PROCESS_TIMEOUT)->run($command);

        // Het kan even duren voordat YouTube de nieuwe zichtbaarheid overal toepast
        for ($attempt = 1; $attempt <= 4 && $this->video->unlisted_since && $this->isAccessError($result); $attempt++) {
            Sleep::for(15)->seconds();
            $result = Process::timeout(self::PROCESS_TIMEOUT)->run($command);
        }

        if ($result->failed()) {
            throw new RuntimeException("yt-dlp is mislukt voor {$this->video->youtube_id}: ".$result->errorOutput());
        }

        $file = $directory.'/audio.mp3';

        if (! is_file($file) || filesize($file) === 0) {
            throw new RuntimeException("De opname van {$this->video->youtube_id} is nog niet beschikbaar.");
        }

        return $file;
    }

    /**
     * YouTube gebruikt beide meldingen voor een video die (nog) privé is.
     */
    private function isAccessError(ProcessResult $result): bool
    {
        return $result->failed() && Str::contains($result->errorOutput(), ['Private video', 'This video is not available']);
    }

    private function store(string $file): string
    {
        $path = "audio/{$this->video->youtube_id}.mp3";
        $disk = Storage::disk('youtube');
        $stream = fopen($file, 'rb');

        try {
            $stored = $disk->writeStream($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        // De schijf geeft geen exceptions, en hierna gaat de video op privé
        if (! $stored || $disk->size($path) !== filesize($file)) {
            throw new RuntimeException("De audio van {$this->video->youtube_id} is niet goed opgeslagen.");
        }

        return $path;
    }

    public function failed(Throwable $exception): void
    {
        $this->video->update(['download_status' => 'failed']);

        // Bijvoorbeeld als de download is afgebroken omdat hij te lang duurde
        if ($this->video->refresh()->unlisted_since) {
            $this->makePrivateAgain();
        }
    }
}
