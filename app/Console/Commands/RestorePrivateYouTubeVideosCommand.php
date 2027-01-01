<?php

namespace App\Console\Commands;

use App\Models\YouTubeVideo;
use App\Services\YouTubeService;
use Illuminate\Console\Command;

/**
 * Vangnet voor als een download werd afgebroken terwijl de video tijdelijk op verborgen stond.
 */
class RestorePrivateYouTubeVideosCommand extends Command
{
    // Langer dan een download kan duren
    private const MAX_DOWNLOAD_MINUTES = 70;

    protected $signature = 'youtube:restore-private';

    protected $description = 'Zet video\'s die na een download op verborgen bleven staan weer op privé';

    public function handle(YouTubeService $youtube): int
    {
        $videos = YouTubeVideo::whereNotNull('unlisted_since')
            ->where(fn ($query) => $query->where('download_status', '!=', 'processing')
                ->orWhere('unlisted_since', '<', now()->subMinutes(self::MAX_DOWNLOAD_MINUTES)))
            ->get();

        $failed = false;

        foreach ($videos as $video) {
            try {
                $youtube->endTemporaryUnlisting($video);
                $this->info("{$video->youtube_id}: weer op privé gezet");
            } catch (\Exception $e) {
                report($e);
                $this->error("{$video->youtube_id}: {$e->getMessage()}");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
