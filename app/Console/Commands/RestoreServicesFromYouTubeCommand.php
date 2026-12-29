<?php

namespace App\Console\Commands;

use App\Models\Agenda;
use App\Models\AgendaItem;
use App\Models\Service;
use App\Models\YouTubeVideo;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RestoreServicesFromYouTubeCommand extends Command
{
    private const WEEKDAYS = ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'];

    protected $signature = 'youtube:restore-services
                            {--from=2026-01-01 : Alleen diensten vanaf deze datum}
                            {--dry-run : Toon alleen wat er zou worden hersteld}
                            {--force : Herstel zonder om bevestiging te vragen}';

    protected $description = 'Herstel verdwenen diensten uit de titel en beschrijving van de YouTube-video\'s';

    public function handle(): int
    {
        $agenda = Agenda::firstWhere('title', 'Kerktijden');

        if (! $agenda) {
            $this->error('De agenda \'Kerktijden\' bestaat niet.');

            return self::FAILURE;
        }

        [$restore, $skipped] = $this->candidates(Carbon::parse($this->option('from'))->startOfDay())
            ->partition(fn (array $candidate) => $candidate['problem'] === null);

        if ($skipped->isNotEmpty()) {
            $this->warn("Niet te herstellen, controleer deze zelf ({$skipped->count()}):");
            $this->table(['Video', 'Titel', 'Reden'], $skipped->map(fn (array $candidate) => [
                $candidate['video']->youtube_id, $candidate['video']->title, $candidate['problem'],
            ]));
        }

        if ($restore->isEmpty()) {
            $this->info('Geen diensten om te herstellen.');

            return self::SUCCESS;
        }

        $this->info("Te herstellen diensten ({$restore->count()}):");
        $this->table(['Datum en tijd', 'Voorganger', 'Video'], $restore->map(fn (array $candidate) => [
            $candidate['start']->format('d-m-Y H:i'), $candidate['pastor'], $candidate['video']->youtube_id,
        ]));

        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Deze {$restore->count()} diensten toevoegen?")) {
            $this->line('Er is niets toegevoegd.');

            return self::SUCCESS;
        }

        DB::transaction(fn () => $restore->each(fn (array $candidate) => $this->restore($agenda, $candidate)));

        $this->info("{$restore->count()} diensten hersteld.");

        return self::SUCCESS;
    }

    /**
     * Afgelopen video's zonder dienst, met datum en tijd in de titel.
     */
    private function candidates(Carbon $from): Collection
    {
        $candidates = YouTubeVideo::whereDoesntHave('services')->get()
            ->map(fn (YouTubeVideo $video) => $this->parse($video))
            ->filter(fn (?array $candidate) => $candidate && $candidate['start']->between($from, now()))
            ->sortBy('start')
            ->values();

        $perMoment = $candidates->countBy(fn (array $candidate) => $candidate['start']->format('YmdHi'));
        $existing = AgendaItem::with('agenda')
            ->where('start_date', '>=', $from->copy()->subDay())
            ->get()
            ->filter(fn (AgendaItem $item) => $item->isChurchService());

        return $candidates->map(function (array $candidate) use ($perMoment, $existing) {
            $nearby = $existing->first(fn (AgendaItem $item) => abs($item->start_date->diffInMinutes($candidate['start'])) < 90);

            $candidate['problem'] = match (true) {
                $candidate['pastor'] === null => 'geen voorganger in de beschrijving',
                ! $candidate['weekday_matches'] => 'de dag klopt niet bij de datum',
                $nearby !== null => 'er staat al een dienst om '.$nearby->start_date->format('H:i'),
                $perMoment[$candidate['start']->format('YmdHi')] > 1 => 'meer video\'s voor hetzelfde moment',
                default => null,
            };

            return $candidate;
        });
    }

    /**
     * Lees een titel als 'Zondag 04-01-2026 10:00'.
     */
    private function parse(YouTubeVideo $video): ?array
    {
        if (preg_match('~(\d{1,2})[-/](\d{1,2})[-/](\d{4})\D+(\d{1,2})[:.](\d{2})~', $video->title, $m) !== 1
            || ! checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return null;
        }

        $start = Carbon::create((int) $m[3], (int) $m[2], (int) $m[1], (int) $m[4], (int) $m[5]);
        $hasWeekday = preg_match('/\b('.implode('|', self::WEEKDAYS).')\b/i', $video->title, $weekday) === 1;

        return [
            'video' => $video,
            'start' => $start,
            // Een andere weekdag wijst op een tikfout in de datum
            'weekday_matches' => ! $hasWeekday || strtolower($weekday[1]) === self::WEEKDAYS[$start->dayOfWeek],
            'pastor' => preg_match('/^\h*Voorganger:\h*(\S.*?)\h*$/mu', (string) $video->description, $pastor) === 1
                ? $pastor[1]
                : null,
        ];
    }

    private function restore(Agenda $agenda, array $candidate): void
    {
        $item = AgendaItem::create([
            'agenda_id' => $agenda->id,
            'uid' => 'youtube-'.$candidate['video']->youtube_id,
            'title' => $candidate['pastor'],
            'description' => '',
            'location' => '',
            'start_date' => $candidate['start'],
            'end_date' => $candidate['start']->copy()->addMinutes(90),
        ]);

        // Zonder youtube_url, zodat de automatisering deze video's met rust laat
        Service::create([
            'agenda_item_id' => $item->id,
            'pastor' => $candidate['pastor'],
            'youtube_video_id' => $candidate['video']->id,
        ]);
    }
}
