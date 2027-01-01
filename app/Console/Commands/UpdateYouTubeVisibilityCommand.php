<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Models\YouTubeVideo;
use App\Services\YouTubeService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use RuntimeException;

class UpdateYouTubeVisibilityCommand extends Command
{
    /**
     * Zolang na afloop proberen we het nog; oudere diensten blijven ongemoeid.
     */
    private const DAYS_BACK = 7;

    protected $signature = 'youtube:update-visibility
                            {--dry-run : Toon alleen wat er zou veranderen}
                            {--service= : Alleen de dienst met dit id}';

    protected $description = 'Zet video\'s van diensten op openbaar en na de dienst op privé';

    public function handle(YouTubeService $youtube): int
    {
        // Per video, want een link kan per ongeluk bij twee diensten staan
        $videos = $this->services()
            ->groupBy(fn (Service $service) => (string) $service->youtubeIdFromUrl())
            ->forget('');

        $pending = $videos
            ->map(fn (Collection $services) => $this->desiredVisibility($services))
            ->filter(fn (?string $visibility, string $id) => $visibility
                && $videos[$id]->contains(fn (Service $service) => $service->youtube_visibility_applied !== $visibility));

        if ($pending->isEmpty()) {
            $this->info('Geen video\'s om aan te passen.');

            return self::SUCCESS;
        }

        if ($youtube->requiresAuthentication()) {
            $this->error('YouTube is niet gekoppeld. Log in als beheerder en open: '.route('youtube.oauth.redirect'));

            return self::FAILURE;
        }

        $failed = false;

        foreach ($pending as $videoId => $visibility) {
            $label = $videos[$videoId]->first()->agendaItem->start_date->format('d-m-Y H:i')." ({$videoId})";

            // Van een privévideo kunnen we de audio niet meer ophalen
            if ($visibility === 'private' && $videos[$videoId]->contains(fn (Service $service) => $service->awaitsAudio())) {
                $this->line("{$label}: wacht op de audio voor het prekenarchief");

                continue;
            }

            try {
                $current = $youtube->getVisibility($videoId);

                if ($this->option('dry-run')) {
                    $this->line($current === $visibility
                        ? "{$label}: is al {$visibility}"
                        : "{$label}: {$current} wordt {$visibility}");

                    continue;
                }

                if ($current !== $visibility) {
                    $youtube->setVisibility($videoId, $visibility);
                    $this->reportMissingAudio($videos[$videoId], $visibility, $label);
                    $this->info("{$label}: {$current} is nu {$visibility}");
                }

                Service::whereKey($videos[$videoId]->modelKeys())->update(['youtube_visibility_applied' => $visibility]);
                YouTubeVideo::where('youtube_id', $videoId)->update([
                    'is_published' => $visibility === 'public',
                    'is_hidden' => $visibility === 'private',
                ]);
            } catch (\Exception $e) {
                report($e);
                $this->error("{$label}: {$e->getMessage()}");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  Collection<int, Service>  $services
     */
    private function reportMissingAudio(Collection $services, string $visibility, string $label): void
    {
        $missing = $services->contains(fn (Service $service) => ! $service->youtube_visibility
            && $service->agendaItem->isChurchService()
            && ! $service->isExcludedFromArchive()
            && ! $service->youtubeVideo?->hasAudio());

        if ($visibility === 'private' && $missing) {
            report(new RuntimeException("Video is privé gezet zonder audio voor het prekenarchief: {$label}"));
        }
    }

    /**
     * @return Collection<int, Service>
     */
    private function services(): Collection
    {
        $automation = config('youtube.automation');

        return Service::with(['agendaItem.agenda', 'youtubeVideo'])
            ->when($this->option('service'), fn ($query, $id) => $query->whereKey($id))
            ->whereNotNull('youtube_url')
            ->where('youtube_url', '!=', '')
            ->whereHas('agendaItem', fn ($query) => $query->whereBetween('start_date', [
                now()->subHours($automation['hours_public_after'])->subDays(self::DAYS_BACK),
                now()->addDays($automation['days_before']),
            ]))
            ->get();
    }

    /**
     * Een handmatige keuze gaat voor; anders telt de dienst die het laatst eindigt.
     *
     * @param  Collection<int, Service>  $services
     */
    private function desiredVisibility(Collection $services): ?string
    {
        $service = $services->first(fn (Service $service) => $service->youtube_visibility)
            ?? $services->sortByDesc(fn (Service $service) => $service->agendaItem->endsAt())->first();

        return $service->desiredYoutubeVisibility();
    }
}
