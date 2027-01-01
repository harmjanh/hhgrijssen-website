<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasFactory;

    /** Diensten en avonden met een van deze woorden in de titel komen nooit in het prekenarchief */
    private const NOT_IN_ARCHIVE = [
        'rouwdienst', 'huwelijksdienst', 'trouwdienst', 'bezinningsuur',
        'vereniging', 'catechisatie', 'catechese', 'psalmzang',
    ];

    protected $fillable = [
        'agenda_item_id',
        'youtube_video_id',
        'pastor',
        'liturgy',
        'vragen',
        'youtube_url',
        'youtube_visibility',
        'youtube_visibility_applied',
    ];

    protected static function booted(): void
    {
        // Een andere video moet opnieuw de juiste zichtbaarheid krijgen
        static::updating(function (Service $service) {
            if ($service->isDirty('youtube_url') && ! $service->isDirty('youtube_visibility_applied')) {
                $service->youtube_visibility_applied = null;
            }
        });
    }

    /**
     * Video-id uit de YouTube-link (watch, live, embed, shorts of youtu.be).
     */
    public function youtubeIdFromUrl(): ?string
    {
        return preg_match(
            '~(?:youtu\.be/|youtube\.com/(?:live/|embed/|shorts/|watch\?(?:[^#]*&)?v=))([\w-]{11})(?![\w-])~',
            (string) $this->youtube_url,
            $matches,
        ) === 1 ? $matches[1] : null;
    }

    /**
     * Als youtubeIdFromUrl(), maar null als dezelfde link ook bij een andere dienst staat.
     */
    public function uniqueYoutubeIdFromUrl(): ?string
    {
        $youtubeId = $this->youtubeIdFromUrl();

        if (! $youtubeId) {
            return null;
        }

        $shared = static::whereKeyNot($this->getKey())
            ->where('youtube_url', 'like', "%{$youtubeId}%")
            ->exists();

        return $shared ? null : $youtubeId;
    }

    /**
     * Voorganger zoals die op YouTube komt, of null als die nog niet bekend is. Zolang die
     * bij de dienst nog leeg is, gebruiken we de titel van het agendapunt.
     */
    public function youtubePastor(): ?string
    {
        $pastor = trim((string) $this->pastor) ?: trim(Str::before((string) $this->agendaItem?->title, ' - '));

        return preg_match('/^(ds|dr|drs|prof|kand|kandidaat|eerw|eerwaarde|leesdienst)\b/i', $pastor) === 1
            ? Str::ucfirst($pastor)
            : null;
    }

    /**
     * De gegeven omschrijving, met de voorganger van deze dienst.
     */
    public function youtubeDescription(string $description): string
    {
        $description = trim((string) preg_replace('/^\h*Voorganger:.*\R*/mu', '', $description));
        $pastor = $this->youtubePastor();

        return $pastor ? trim("Voorganger: {$pastor}\n\n{$description}") : $description;
    }

    public static function pastorInDescription(?string $description): ?string
    {
        return preg_match('/^\h*Voorganger:\h*(\S.*?)\h*$/mu', (string) $description, $matches) === 1
            ? $matches[1]
            : null;
    }

    /**
     * Of we voor het prekenarchief nog op de audio wachten. Rouw- en huwelijksdiensten en
     * diensten die verborgen of privé moeten zijn, komen niet automatisch in het archief.
     */
    public function awaitsAudio(): bool
    {
        if (in_array($this->youtube_visibility, ['private', 'unlisted'], true)
            || ! $this->agendaItem?->isChurchService()
            || $this->isExcludedFromArchive()
            || $this->youtubeVideo?->hasAudio()) {
            return false;
        }

        $automation = config('youtube.automation');

        return now()->lessThan($this->agendaItem->endsAt()
            ->addHours($automation['hours_public_after'] + $automation['audio_wait_hours']));
    }

    /**
     * Of de audio in het archief op te vragen is. Diensten die bewust
     * privé of verborgen zijn, kan alleen een beheerder toevoegen.
     */
    public function canRequestAudio(bool $isAdmin): bool
    {
        // Dezelfde drie uur als het archief, dan is de uitzending klaar
        if (! $this->youtubeVideo?->url || $this->youtubeVideo->hasAudio() || $this->isExcludedFromArchive()
            || ! $this->start_date?->copy()->addHours(3)->isPast()) {
            return false;
        }

        return $isAdmin || ! in_array($this->youtube_visibility, ['private', 'unlisted'], true);
    }

    /**
     * Zichtbaarheid die de video nu hoort te hebben, of null als we er vanaf blijven.
     */
    public function desiredYoutubeVisibility(): ?string
    {
        if ($this->youtube_visibility) {
            return $this->youtube_visibility;
        }

        if (! $this->agendaItem?->isChurchService()) {
            return null;
        }

        $publicUntil = $this->agendaItem->endsAt()->addHours(config('youtube.automation.hours_public_after'));

        return now()->lessThan($publicUntil) ? 'public' : config('youtube.automation.visibility_after');
    }

    public function agendaItem()
    {
        return $this->belongsTo(AgendaItem::class);
    }

    public function youtubeVideo()
    {
        return $this->belongsTo(YouTubeVideo::class);
    }

    /**
     * Only services that have a linked YouTube video with a URL.
     */
    public function scopeHasYoutubeUrl($query)
    {
        return $query->whereHas('youtubeVideo', fn ($query) => $query->whereNotNull('url')->where('url', '!=', ''));
    }

    /**
     * Diensten met een video die in het prekenarchief mogen staan. Zie ook isExcludedFromArchive().
     */
    public function scopeInArchive($query)
    {
        $query->hasYoutubeUrl();

        foreach (self::NOT_IN_ARCHIVE as $word) {
            $query->whereDoesntHave('agendaItem', fn ($query) => $query->where('title', 'like', "%{$word}%"))
                ->whereDoesntHave('youtubeVideo', fn ($query) => $query->where('title', 'like', "%{$word}%"))
                ->where('services.pastor', 'not like', "%{$word}%");
        }

        return $query;
    }

    public function isExcludedFromArchive(): bool
    {
        // Ook de videotitel, want een bezinningsuur heet in de agenda soms 'Avondmaalsbijeenkomst'
        return Str::contains(
            "{$this->agendaItem?->title}\n{$this->pastor}\n{$this->youtubeVideo?->title}",
            self::NOT_IN_ARCHIVE,
            ignoreCase: true,
        );
    }

    public function files()
    {
        return $this->hasMany(ServiceFile::class)->orderBy('sort_order');
    }

    public function getStartDateAttribute()
    {
        return $this->agendaItem?->start_date;
    }

    public function getFormattedStartDateAttribute()
    {
        return $this->start_date?->format('d-m-Y H:i');
    }

    public function getFormattedStartTimeAttribute()
    {
        return $this->start_date?->format('H:i');
    }

    public function getFormattedStartDateOnlyAttribute()
    {
        return $this->start_date?->format('d-m-Y');
    }
}
