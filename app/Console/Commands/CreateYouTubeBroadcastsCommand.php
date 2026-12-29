<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Models\YouTubeVideo;
use App\Services\YouTubeService;
use Google\Service\YouTube\LiveBroadcast;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class CreateYouTubeBroadcastsCommand extends Command
{
    protected $signature = 'youtube:create-broadcasts
                            {--dry-run : Toon alleen wat er zou worden aangemaakt}
                            {--service= : Alleen de dienst met dit id}';

    protected $description = 'Maak een YouTube-uitzending aan voor diensten die er enkele dagen vooraf nog geen hebben';

    public function handle(YouTubeService $youtube): int
    {
        $services = $this->servicesWithoutVideo();

        if ($services->isEmpty()) {
            $this->info('Alle komende diensten hebben een YouTube-link.');

            return self::SUCCESS;
        }

        if ($youtube->requiresAuthentication()) {
            $this->error('YouTube is niet gekoppeld. Log in als beheerder en open: '.route('youtube.oauth.redirect'));

            return self::FAILURE;
        }

        try {
            $upcoming = $youtube->getUpcomingBroadcasts();
            $template = $youtube->getBroadcastTemplate($upcoming);
        } catch (\Exception $e) {
            report($e);
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $streamId = config('youtube.automation.stream_id') ?: $template?->getContentDetails()->getBoundStreamId();

        if (! $streamId) {
            // Zonder stream komt er geen beeld van de encoder in de uitzending
            $this->error('Geen eerdere uitzending met een stream gevonden. Stel YOUTUBE_STREAM_ID in.');

            return self::FAILURE;
        }

        $failed = false;

        foreach ($services as $service) {
            $title = $this->title($service);

            try {
                $broadcast = $this->findBroadcast($upcoming, $service);

                if ($this->option('dry-run')) {
                    $this->line($broadcast
                        ? "{$title}: bestaande uitzending {$broadcast->getId()} wordt gekoppeld"
                        : "{$title}: uitzending wordt aangemaakt ({$this->visibility($service)}), voorganger: ".($this->pastor($service) ?? 'onbekend'));

                    continue;
                }

                $created = ! $broadcast;

                if ($created) {
                    $broadcast = $youtube->createBroadcast(
                        $title,
                        $this->description($service, $template),
                        $service->agendaItem->start_date,
                        $service->agendaItem->endsAt(),
                        $this->visibility($service),
                        $template,
                    );
                    $upcoming[] = $broadcast;
                }

                if (! $broadcast->getContentDetails()?->getBoundStreamId()) {
                    $youtube->bindBroadcast($broadcast->getId(), $streamId);
                }

                $this->link($service, $broadcast);
                $this->info("{$title}: ".($created ? 'aangemaakt' : 'gekoppeld')." ({$broadcast->getId()})");
            } catch (\Exception $e) {
                // De volgende keer vinden we een al aangemaakte uitzending terug op starttijd
                report($e);
                $this->error("{$title}: {$e->getMessage()}");
                $failed = true;
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return Collection<int, Service>
     */
    private function servicesWithoutVideo(): Collection
    {
        return Service::with('agendaItem.agenda')
            ->when($this->option('service'), fn ($query, $id) => $query->whereKey($id))
            ->where(fn ($query) => $query->whereNull('youtube_url')->orWhere('youtube_url', ''))
            ->whereHas('agendaItem', fn ($query) => $query
                ->where('start_date', '>', now())
                ->where('start_date', '<=', now()->addDays(config('youtube.automation.days_before'))))
            ->get()
            ->filter(fn (Service $service) => $service->agendaItem->isChurchService()
                || $service->agendaItem->isFamilyService())
            ->sortBy(fn (Service $service) => $service->agendaItem->start_date)
            ->values();
    }

    /**
     * @param  LiveBroadcast[]  $broadcasts
     */
    private function findBroadcast(array $broadcasts, Service $service): ?LiveBroadcast
    {
        $start = $service->agendaItem->start_date->timestamp;

        return collect($broadcasts)->first(
            fn (LiveBroadcast $broadcast) => strtotime((string) $broadcast->getSnippet()->getScheduledStartTime()) === $start,
        );
    }

    /**
     * Zelfde opbouw als de handmatig gemaakte uitzendingen: "Zondag 26-10-2025 18:30"
     */
    private function title(Service $service): string
    {
        $start = $service->agendaItem->start_date;

        return Str::ucfirst($start->copy()->locale('nl')->isoFormat('dddd DD-MM-YYYY HH:mm'));
    }

    private function visibility(Service $service): string
    {
        return $service->youtube_visibility
            ?? ($service->agendaItem->isFamilyService() ? 'unlisted' : 'public');
    }

    /**
     * Neem de tekst van de vorige uitzending over (o.a. collecten), met de juiste voorganger.
     */
    private function description(Service $service, ?LiveBroadcast $template): string
    {
        $description = (string) $template?->getSnippet()->getDescription();
        $description = trim((string) preg_replace('/^\h*Voorganger:.*\R*/mu', '', $description));

        $pastor = $this->pastor($service);

        return $pastor ? trim("Voorganger: {$pastor}\n\n{$description}") : $description;
    }

    /**
     * Voorganger van de dienst, of van het agendapunt zolang die bij de dienst nog leeg is.
     */
    private function pastor(Service $service): ?string
    {
        $pastor = trim((string) $service->pastor) ?: trim(Str::before($service->agendaItem->title, ' - '));

        return preg_match('/^(ds|dr|drs|prof|kand|kandidaat|eerw|eerwaarde|leesdienst)\b/i', $pastor) === 1
            ? Str::ucfirst($pastor)
            : null;
    }

    private function link(Service $service, LiveBroadcast $broadcast): void
    {
        $url = 'https://www.youtube.com/watch?v='.$broadcast->getId();
        $visibility = $broadcast->getStatus()->getPrivacyStatus();

        $video = YouTubeVideo::updateOrCreate(['youtube_id' => $broadcast->getId()], [
            'url' => $url,
            'title' => $broadcast->getSnippet()->getTitle(),
            'description' => $broadcast->getSnippet()->getDescription(),
            'is_published' => $visibility === 'public',
            'is_hidden' => $visibility === 'private',
        ]);

        $service->update(['youtube_url' => $url, 'youtube_video_id' => $video->id]);
    }
}
