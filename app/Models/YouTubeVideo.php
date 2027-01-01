<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class YouTubeVideo extends Model
{
    protected $guarded = [];

    protected $table = 'youtube_videos';

    protected $casts = [
        'published_at' => 'datetime',
        'downloaded_at' => 'datetime',
        'unlisted_since' => 'datetime',
    ];

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeHidden($query)
    {
        return $query->where('is_hidden', true);
    }

    public function scopeVisible($query)
    {
        return $query->where('is_hidden', false);
    }

    public function scopeDownloaded($query)
    {
        return $query->where('download_status', 'completed');
    }

    public function scopeNotDownloaded($query)
    {
        return $query->whereNull('download_status')->orWhere('download_status', '!=', 'completed');
    }

    public function scopeDownloadFailed($query)
    {
        return $query->where('download_status', 'failed');
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'youtube_video_id');
    }

    /**
     * Pad voor de audio, bijvoorbeeld audio/2026-12-27_18-30_ds-w-kos.mp3. Zonder dienst
     * (of als de naam al bezet is) gebruiken we het YouTube-id.
     */
    public function newAudioPath(): string
    {
        $service = $this->services()->with('agendaItem')->get()
            ->filter(fn (Service $service) => $service->agendaItem?->start_date)
            ->sortBy(fn (Service $service) => $service->agendaItem->start_date)
            ->first();

        if (! $service) {
            return "audio/{$this->youtube_id}.mp3";
        }

        $pastor = trim((string) $service->pastor) ?: Str::before((string) $service->agendaItem->title, ' - ');
        $name = rtrim($service->agendaItem->start_date->format('Y-m-d_H-i').'_'.Str::slug($pastor), '_');

        $taken = static::whereKeyNot($this->getKey())->where('audio_file_path', "audio/{$name}.mp3")->exists();

        return $taken ? "audio/{$name}_{$this->youtube_id}.mp3" : "audio/{$name}.mp3";
    }

    /**
     * Check if video has been downloaded
     */
    public function isDownloaded(): bool
    {
        return $this->download_status === 'completed' && !empty($this->video_file_path);
    }

    /**
     * Check if audio has been extracted
     */
    public function hasAudio(): bool
    {
        return $this->download_status === 'completed' && !empty($this->audio_file_path);
    }

    /**
     * Of de audio nu wordt opgehaald. Na 70 minuten is de download afgebroken.
     */
    public function isDownloading(): bool
    {
        return $this->download_status === 'processing' && $this->updated_at?->greaterThan(now()->subMinutes(70));
    }

    /**
     * Get the full path to the video file (works with both local and S3)
     */
    public function getVideoFilePath(): ?string
    {
        if (!$this->video_file_path) {
            return null;
        }

        $disk = Storage::disk('youtube');
        
        // For S3, return the URL or path
        if (config('filesystems.disks.youtube.driver') === 's3') {
            return $disk->url($this->video_file_path);
        }

        // For local storage, return the full path
        return $disk->path($this->video_file_path);
    }

    /**
     * Get the full path to the audio file (works with both local and S3)
     */
    public function getAudioFilePath(): ?string
    {
        if (!$this->audio_file_path) {
            return null;
        }

        $disk = Storage::disk('youtube');
        
        // For S3, return the URL or path
        if (config('filesystems.disks.youtube.driver') === 's3') {
            return $disk->url($this->audio_file_path);
        }

        // For local storage, return the full path
        return $disk->path($this->audio_file_path);
    }
}


