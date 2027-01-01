<?php

namespace App\Console\Commands;

use App\Jobs\DownloadYouTubeVideo;
use App\Models\Service;
use App\Models\YouTubeVideo;
use Illuminate\Console\Command;

class DownloadServiceAudioCommand extends Command
{
    protected $signature = 'youtube:download-audio
                            {--dry-run : Toon alleen van welke diensten de audio wordt opgehaald}
                            {--service= : Alleen de dienst met dit id}';

    protected $description = 'Haal na afloop van een dienst de audio op voor het prekenarchief';

    public function handle(): int
    {
        $services = Service::with(['agendaItem.agenda', 'youtubeVideo'])
            ->when($this->option('service'), fn ($query, $id) => $query->whereKey($id))
            ->where(fn ($query) => $query->whereNull('youtube_visibility_applied')
                ->orWhere('youtube_visibility_applied', '!=', 'private'))
            ->whereHas('agendaItem', fn ($query) => $query->whereBetween('start_date', [now()->subDays(2), now()]))
            ->get()
            ->filter(fn (Service $service) => $service->agendaItem->endsAt()->isPast() && $service->awaitsAudio());

        foreach ($services as $service) {
            $video = $this->video($service);

            if (! $video || $video->hasAudio()) {
                continue;
            }

            $this->line($service->agendaItem->start_date->format('d-m-Y H:i')." ({$video->youtube_id}): audio ophalen");

            if (! $this->option('dry-run')) {
                // De job is uniek per video, dus een lopende download start niet dubbel
                DownloadYouTubeVideo::dispatch($video);
            }
        }

        return self::SUCCESS;
    }

    /**
     * De video van de dienst, ook als die nog niet door youtube:sync is opgehaald.
     */
    private function video(Service $service): ?YouTubeVideo
    {
        $youtubeId = $service->uniqueYoutubeIdFromUrl();

        if (! $youtubeId || $service->youtubeVideo?->youtube_id === $youtubeId) {
            return $service->youtubeVideo;
        }

        $attributes = [
            'url' => 'https://www.youtube.com/watch?v='.$youtubeId,
            'title' => $service->agendaItem->start_date->format('d-m-Y H:i'),
        ];

        if ($this->option('dry-run')) {
            return YouTubeVideo::firstOrNew(['youtube_id' => $youtubeId], $attributes);
        }

        $video = YouTubeVideo::firstOrCreate(['youtube_id' => $youtubeId], $attributes);
        $service->update(['youtube_video_id' => $video->id]);

        return $video;
    }
}
