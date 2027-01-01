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
    ];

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
     * Only real services, so no society evenings or pickup moments.
     */
    public function scopeChurchServices($query)
    {
        return $query->whereHas('agendaItem', fn ($query) => $query->forServices());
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
