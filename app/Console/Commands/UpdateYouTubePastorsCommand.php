<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Models\YouTubeVideo;
use App\Services\YouTubeService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class UpdateYouTubePastorsCommand extends Command
{
    protected $signature = 'youtube:update-pastors
                            {--dry-run : Toon alleen wat er zou veranderen}
                            {--service= : Alleen de dienst met dit id}';

    protected $description = 'Werk de voorganger in de omschrijving van komende uitzendingen bij';

    public function handle(YouTubeService $youtube): int
    {
        $services = $this->services();

        if ($services->isEmpty()) {
            $this->info('Geen komende uitzendingen om te controleren.');

            return self::SUCCESS;
        }

        if ($youtube->requiresAuthentication()) {
            $this->error('YouTube is niet gekoppeld. Log in als beheerder en open: '.route('youtube.oauth.redirect'));

            return self::FAILURE;
        }

        try {
            $snippets = $youtube->getSnippets($services->keys()->map(fn ($id) => (string) $id)->all());
        } catch (\Exception $e) {
            report($e);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $failed = false;
        $changed = 0;

        foreach ($snippets as $videoId => $snippet) {
            $service = $services[$videoId];
            $current = Service::pastorInDescription($snippet->getDescription());
            $pastor = $service->youtubePastor();

            if (mb_strtolower((string) $current) === mb_strtolower($pastor)) {
                continue;
            }

            $changed++;
            $label = $service->agendaItem->start_date->format('d-m-Y H:i')." ({$videoId}): ".($current ?? 'geen voorganger');

            if ($this->option('dry-run')) {
                $this->line("{$label} wordt {$pastor}");

                continue;
            }

            try {
                $description = $service->youtubeDescription((string) $snippet->getDescription());
                $youtube->setDescription($videoId, $snippet, $description);
                YouTubeVideo::where('youtube_id', $videoId)->update(['description' => $description]);
                $this->info("{$label} is nu {$pastor}");
            } catch (\Exception $e) {
                report($e);
                $this->error("{$label}: {$e->getMessage()}");
                $failed = true;
            }
        }

        if ($changed === 0) {
            $this->info('Alle voorgangers kloppen.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Komende diensten met een bekende voorganger, per video-id.
     *
     * @return Collection<string, Service>
     */
    private function services(): Collection
    {
        return Service::with('agendaItem.agenda')
            ->when($this->option('service'), fn ($query, $id) => $query->whereKey($id))
            ->whereNotNull('youtube_url')
            ->where('youtube_url', '!=', '')
            ->whereHas('agendaItem', fn ($query) => $query->where('start_date', '>', now()))
            ->get()
            ->filter(fn (Service $service) => $service->agendaItem->isChurchService() && $service->youtubePastor())
            // Bij een link die bij twee diensten staat weten we niet welke voorganger klopt
            ->keyBy(fn (Service $service) => (string) $service->uniqueYoutubeIdFromUrl())
            ->forget('');
    }
}
