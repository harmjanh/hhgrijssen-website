<?php

namespace App\Console\Commands;

use App\Jobs\ProcessYouTubeVideo;
use App\Services\YouTubeService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncYouTubeVideosCommand extends Command
{
    protected $signature = 'youtube:sync
                            {--channel-id= : YouTube channel ID to sync from}
                            {--max-results=50 : Maximum number of videos to sync}
                            {--queue : Dispatch jobs to queue instead of processing immediately}';

    protected $description = 'Sync YouTube videos from a channel to the database using OAuth 2.0 authentication';

    public function handle(YouTubeService $youtubeService)
    {
        $channelId = $this->option('channel-id') ?: config('youtube.channel_id');
        $maxResults = (int) $this->option('max-results');
        $useQueue = $this->option('queue');

        if (!$channelId) {
            $this->error('Channel ID is required. Please provide it via --channel-id option or set YOUTUBE_CHANNEL_ID in your .env file.');
            return 1;
        }

        $this->info("Syncing videos from channel: {$channelId}");
        $this->info("Max results: {$maxResults}");
        $this->info("Using queue: " . ($useQueue ? 'Yes' : 'No'));

        // Check if OAuth authentication is required
        if ($youtubeService->requiresAuthentication()) {
            $this->error('YouTube is niet gekoppeld. Log in als beheerder en open: ' . route('youtube.oauth.redirect'));

            return 1;
        }

        try {
            $result = $this->syncVideos($youtubeService, $channelId, $maxResults, $useQueue);

            $this->info("Sync completed successfully!");
            $this->info("Added: {$result['new']} new videos");
            $this->info("Updated: {$result['updated']} existing videos");
            $this->info("Total processed: {$result['total']} videos");

            if ($useQueue) {
                $this->info("Jobs have been dispatched to the queue. Run 'php artisan queue:work' to process them.");
            }

        } catch (\Exception $e) {
            $this->error("Error syncing YouTube videos: " . $e->getMessage());
            Log::error('YouTube sync error: ' . $e->getMessage(), [
                'channel_id' => $channelId,
                'max_results' => $maxResults,
                'use_queue' => $useQueue,
                'trace' => $e->getTraceAsString()
            ]);

            // If it's an authentication error, point to the login page
            if (str_contains($e->getMessage(), 'authentication') || str_contains($e->getMessage(), 'unauthorized')) {
                $this->info('It appears your authentication token has expired.');
                $this->info('Log in als beheerder en open: ' . route('youtube.oauth.redirect'));
            }

            return 1;
        }

        return 0;
    }

    /**
     * Sync videos using generator for memory efficiency
     */
    private function syncVideos(YouTubeService $youtubeService, string $channelId, int $maxResults, bool $useQueue): array
    {
        $result = [
            'new' => 0,
            'updated' => 0,
            'total' => 0
        ];

        $progressBar = $this->output->createProgressBar($maxResults);
        $progressBar->start();

        foreach ($youtubeService->getAllVideosFromChannel($channelId, $maxResults) as $videoData) {
            $result['total']++;

            if ($useQueue) {
                // Dispatch job to queue
                ProcessYouTubeVideo::dispatch($videoData);
                $result['new']++; // We assume it's new when dispatching to queue
            } else {
                // Process immediately
                $existingVideo = \App\Models\YouTubeVideo::where('youtube_id', $videoData['youtube_id'])->first();

                if ($existingVideo) {
                    $existingVideo->update($videoData);
                    $result['updated']++;
                } else {
                    \App\Models\YouTubeVideo::create($videoData);
                    $result['new']++;
                }
            }

            $progressBar->advance();

            // Log progress every 50 videos
            if ($result['total'] % 50 === 0) {
                $this->newLine();
                $this->info("Processed {$result['total']} videos...");
            }
        }

        $progressBar->finish();
        $this->newLine();

        return $result;
    }
}
