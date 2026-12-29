<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Service extends Model
{
    use HasFactory;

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
     * Of we voor het prekenarchief nog op de audio wachten. Rouw- en huwelijksdiensten en
     * diensten die verborgen of privé moeten zijn, komen niet automatisch in het archief.
     */
    public function awaitsAudio(): bool
    {
        if (in_array($this->youtube_visibility, ['private', 'unlisted'], true)
            || ! $this->agendaItem?->isChurchService()
            || $this->youtubeVideo?->hasAudio()) {
            return false;
        }

        $automation = config('youtube.automation');

        return now()->lessThan($this->agendaItem->endsAt()
            ->addHours($automation['hours_public_after'] + $automation['audio_wait_hours']));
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
