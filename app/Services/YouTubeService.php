<?php

namespace App\Services;

use App\Models\YouTubeVideo;
use Carbon\CarbonInterface;
use Google\Service\YouTube\LiveBroadcast;
use Google\Service\YouTube\LiveBroadcastContentDetails;
use Google\Service\YouTube\LiveBroadcastSnippet;
use Google\Service\YouTube\LiveBroadcastStatus;
use Google\Service\YouTube\MonitorStreamInfo;
use Google\Service\YouTube\Video;
use Google\Service\YouTube\VideoSnippet;
use Google\Service\YouTube\VideoStatus;

class YouTubeService
{
    private YouTubeOAuthService $oauthService;

    public function __construct(YouTubeOAuthService $oauthService)
    {
        $this->oauthService = $oauthService;
    }

    /**
     * Get channel's uploads playlist ID
     */
    public function getChannelUploadsPlaylistId(string $channelId): string
    {
        $youtube = $this->oauthService->getAuthenticatedYouTubeService();

        $channelResponse = $youtube->channels->listChannels('contentDetails', [
            'id' => $channelId
        ]);

        if (empty($channelResponse->getItems())) {
            throw new \Exception("Channel not found: {$channelId}");
        }

        return $channelResponse->getItems()[0]
            ->getContentDetails()
            ->getRelatedPlaylists()
            ->getUploads();
    }

    /**
     * Get video IDs from a playlist (generator for memory efficiency)
     */
    public function getVideoIdsFromPlaylist(string $playlistId, int $maxResults = 50): \Generator
    {
        $youtube = $this->oauthService->getAuthenticatedYouTubeService();
        $nextPageToken = null;
        $totalProcessed = 0;

        do {
            $params = [
                'playlistId' => $playlistId,
                'maxResults' => min(50, $maxResults - $totalProcessed), // YouTube API max is 50
            ];

            if ($nextPageToken) {
                $params['pageToken'] = $nextPageToken;
            }

            $playlistItemsResponse = $youtube->playlistItems->listPlaylistItems('snippet', $params);

            foreach ($playlistItemsResponse->getItems() as $item) {
                if ($totalProcessed >= $maxResults) {
                    break 2;
                }

                yield $item->getSnippet()->getResourceId()->getVideoId();
                $totalProcessed++;
            }

            $nextPageToken = $playlistItemsResponse->getNextPageToken();

        } while ($nextPageToken && $totalProcessed < $maxResults);
    }

    /**
     * Get detailed video information by IDs (generator for memory efficiency)
     */
    public function getVideosByIds(array $videoIds): \Generator
    {
        $youtube = $this->oauthService->getAuthenticatedYouTubeService();

        // Process videos in batches of 50 (YouTube API limit)
        $batches = array_chunk($videoIds, 50);

        foreach ($batches as $batch) {
            $videosResponse = $youtube->videos->listVideos('snippet,status', [
                'id' => implode(',', $batch)
            ]);

            foreach ($videosResponse->getItems() as $video) {
                yield $this->extractVideoData($video);
            }
        }
    }

    /**
     * Get all videos from a channel (generator for memory efficiency)
     */
    public function getAllVideosFromChannel(string $channelId, int $maxResults = 50): \Generator
    {
        $uploadsPlaylistId = $this->getChannelUploadsPlaylistId($channelId);

        $videoIds = [];
        foreach ($this->getVideoIdsFromPlaylist($uploadsPlaylistId, $maxResults) as $videoId) {
            $videoIds[] = $videoId;

            // Process in batches to avoid memory issues
            if (count($videoIds) >= 50) {
                foreach ($this->getVideosByIds($videoIds) as $videoData) {
                    yield $videoData;
                }
                $videoIds = [];
            }
        }

        // Process remaining videos
        if (!empty($videoIds)) {
            foreach ($this->getVideosByIds($videoIds) as $videoData) {
                yield $videoData;
            }
        }
    }

    /**
     * Extract video data from YouTube API response
     */
    private function extractVideoData($video): array
    {
        $snippet = $video->getSnippet();
        $status = $video->getStatus();

        return [
            'youtube_id' => $video->getId(),
            'title' => $snippet->getTitle(),
            'description' => $snippet->getDescription(),
            'thumbnail_url' => $snippet->getThumbnails()->getDefault()->getUrl(),
            'published_at' => $snippet->getPublishedAt(),
            'url' => 'https://www.youtube.com/watch?v=' . $video->getId(),
            'is_published' => $status->getPrivacyStatus() === 'public',
            'is_hidden' => $status->getPrivacyStatus() === 'private',
        ];
    }

    /**
     * Check if OAuth authentication is required
     */
    public function requiresAuthentication(): bool
    {
        return !$this->oauthService->hasValidCredentials();
    }

    /**
     * Get authorization URL for OAuth flow
     */
    public function getAuthorizationUrl(string $state): string
    {
        return $this->oauthService->getAuthorizationUrl($state);
    }

    /**
     * Complete OAuth flow with authorization code
     */
    public function completeOAuthFlow(string $code): array
    {
        return $this->oauthService->exchangeCodeForToken($code);
    }

    /**
     * Current visibility of a video: public, unlisted or private
     */
    public function getVisibility(string $videoId): string
    {
        return $this->getVideoStatus($videoId)->getPrivacyStatus();
    }

    public function setVisibility(string $videoId, string $visibility): void
    {
        $current = $this->getVideoStatus($videoId);

        // YouTube resets these properties when they are left out of the update
        $status = new VideoStatus;
        $status->setPrivacyStatus($visibility);
        $status->setEmbeddable($current->getEmbeddable());
        $status->setLicense($current->getLicense());
        $status->setPublicStatsViewable($current->getPublicStatsViewable());

        $video = new Video;
        $video->setId($videoId);
        $video->setStatus($status);

        $this->oauthService->getAuthenticatedYouTubeService()->videos->update('status', $video);
    }

    /**
     * @param  string[]  $videoIds
     * @return array<string, VideoSnippet>
     */
    public function getSnippets(array $videoIds): array
    {
        $snippets = [];

        foreach (array_chunk($videoIds, 50) as $ids) {
            $videos = $this->oauthService->getAuthenticatedYouTubeService()
                ->videos->listVideos('snippet', ['id' => implode(',', $ids), 'maxResults' => 50])
                ->getItems();

            foreach ($videos as $video) {
                $snippets[$video->getId()] = $video->getSnippet();
            }
        }

        return $snippets;
    }

    public function setDescription(string $videoId, VideoSnippet $current, string $description): void
    {
        // YouTube clears these properties when they are left out of the update
        $snippet = new VideoSnippet;
        $snippet->setTitle($current->getTitle());
        $snippet->setCategoryId($current->getCategoryId());
        $snippet->setDescription($description);

        if ($current->getTags()) {
            $snippet->setTags($current->getTags());
        }
        if ($current->getDefaultLanguage()) {
            $snippet->setDefaultLanguage($current->getDefaultLanguage());
        }
        if ($current->getDefaultAudioLanguage()) {
            $snippet->setDefaultAudioLanguage($current->getDefaultAudioLanguage());
        }

        $video = new Video;
        $video->setId($videoId);
        $video->setSnippet($snippet);

        $this->oauthService->getAuthenticatedYouTubeService()->videos->update('snippet', $video);
    }

    /**
     * Zet een privévideo op verborgen, zodat yt-dlp erbij kan. We leggen dit eerst vast,
     * zodat de video ook na een crash weer op privé komt.
     */
    public function startTemporaryUnlisting(YouTubeVideo $video): void
    {
        $video->update(['unlisted_since' => now()]);
        $this->setVisibility($video->youtube_id, 'unlisted');
    }

    public function endTemporaryUnlisting(YouTubeVideo $video): void
    {
        $this->setVisibility($video->youtube_id, 'private');
        $video->update(['unlisted_since' => null, 'is_published' => false, 'is_hidden' => true]);
    }

    private function getVideoStatus(string $videoId): VideoStatus
    {
        $items = $this->oauthService->getAuthenticatedYouTubeService()
            ->videos->listVideos('status', ['id' => $videoId])
            ->getItems();

        if (empty($items)) {
            throw new \Exception("YouTube-video niet gevonden: {$videoId}");
        }

        return $items[0]->getStatus();
    }

    /**
     * All broadcasts that are planned on the channel
     *
     * @return LiveBroadcast[]
     */
    public function getUpcomingBroadcasts(): array
    {
        $youtube = $this->oauthService->getAuthenticatedYouTubeService();
        $broadcasts = [];
        $pageToken = null;

        do {
            $response = $youtube->liveBroadcasts->listLiveBroadcasts('id,snippet,status,contentDetails', array_filter([
                'broadcastStatus' => 'upcoming',
                'maxResults' => 50,
                'pageToken' => $pageToken,
            ]));

            array_push($broadcasts, ...$response->getItems());
            $pageToken = $response->getNextPageToken();
        } while ($pageToken);

        return $broadcasts;
    }

    /**
     * The most recent broadcast that has a stream. New broadcasts copy its settings,
     * so they work with the encoder in the church without extra configuration.
     *
     * @param  LiveBroadcast[]  $upcoming
     */
    public function getBroadcastTemplate(array $upcoming): ?LiveBroadcast
    {
        $template = $this->latestWithStream($upcoming);

        if ($template) {
            return $template;
        }

        $completed = $this->oauthService->getAuthenticatedYouTubeService()
            ->liveBroadcasts->listLiveBroadcasts('id,snippet,status,contentDetails', [
                'broadcastStatus' => 'completed',
                'maxResults' => 50,
            ])->getItems();

        return $this->latestWithStream($completed);
    }

    /**
     * @param  LiveBroadcast[]  $broadcasts
     */
    private function latestWithStream(array $broadcasts): ?LiveBroadcast
    {
        return collect($broadcasts)
            ->filter(fn (LiveBroadcast $broadcast) => $broadcast->getContentDetails()?->getBoundStreamId())
            ->sortByDesc(fn (LiveBroadcast $broadcast) => strtotime((string) $broadcast->getSnippet()->getScheduledStartTime()))
            ->first();
    }

    public function createBroadcast(
        string $title,
        string $description,
        CarbonInterface $start,
        CarbonInterface $end,
        string $visibility,
        ?LiveBroadcast $template,
    ): LiveBroadcast {
        $snippet = new LiveBroadcastSnippet;
        $snippet->setTitle($title);
        $snippet->setDescription($description);
        $snippet->setScheduledStartTime($start->toIso8601String());
        $snippet->setScheduledEndTime($end->toIso8601String());

        $status = new LiveBroadcastStatus;
        $status->setPrivacyStatus($visibility);
        $status->setSelfDeclaredMadeForKids(false);

        $broadcast = new LiveBroadcast;
        $broadcast->setSnippet($snippet);
        $broadcast->setStatus($status);
        $broadcast->setContentDetails($this->copyContentDetails($template?->getContentDetails()));

        return $this->oauthService->getAuthenticatedYouTubeService()
            ->liveBroadcasts->insert('id,snippet,status,contentDetails', $broadcast);
    }

    private function copyContentDetails(?LiveBroadcastContentDetails $source): LiveBroadcastContentDetails
    {
        $details = new LiveBroadcastContentDetails;

        if (! $source) {
            return $details;
        }

        $details->setEnableAutoStart($source->getEnableAutoStart());
        $details->setEnableAutoStop($source->getEnableAutoStop());
        $details->setEnableDvr($source->getEnableDvr());
        $details->setEnableEmbed($source->getEnableEmbed());
        $details->setRecordFromStart($source->getRecordFromStart());
        $details->setLatencyPreference($source->getLatencyPreference());

        if ($source->getMonitorStream()) {
            $monitor = new MonitorStreamInfo;
            $monitor->setEnableMonitorStream($source->getMonitorStream()->getEnableMonitorStream());
            $monitor->setBroadcastStreamDelayMs($source->getMonitorStream()->getBroadcastStreamDelayMs());
            $details->setMonitorStream($monitor);
        }

        return $details;
    }

    public function bindBroadcast(string $broadcastId, string $streamId): void
    {
        $this->oauthService->getAuthenticatedYouTubeService()
            ->liveBroadcasts->bind($broadcastId, 'id,contentDetails', ['streamId' => $streamId]);
    }
}
