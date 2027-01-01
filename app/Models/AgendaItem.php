<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $agenda_id
 * @property string $uid
 * @property string $title
 * @property string $description
 * @property string $location
 * @property \Carbon\Carbon $start_date
 * @property \Carbon\Carbon $end_date
 * @property bool $sync_locked
 * @property \Carbon\Carbon|null $feed_start_date
 */
class AgendaItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'sync_locked' => 'boolean',
        'feed_start_date' => 'datetime',
    ];

    public function agenda()
    {
        return $this->belongsTo(Agenda::class);
    }

    public function service()
    {
        return $this->hasOne(Service::class);
    }

    /**
     * Of dit agendapunt een kerkdienst is.
     *
     * De agenda 'Kerktijden' bevat alleen diensten. In 'Erediensten' staan ook
     * verenigingsavonden; daar herkennen we een dienst aan de voorganger in de titel.
     */
    public function isChurchService(): bool
    {
        // Ook als zo'n agendapunt per ongeluk in de verkeerde agenda staat
        if (preg_match('/vereniging|collectemunten/i', (string) $this->title) === 1) {
            return false;
        }

        return match ($this->agenda?->title) {
            'Kerktijden' => true,
            'Erediensten' => preg_match(
                '/^\s*(ds|dr|drs|prof|kand|kandidaat|eerw|eerwaarde|leesdienst|nog niet bekend)\b/i',
                (string) $this->title,
            ) === 1,
            default => false,
        };
    }

    /**
     * Of dit agendapunt een rouw- of huwelijksdienst is. Die staan in de agenda
     * 'Erediensten' zonder voorganger in de titel.
     */
    public function isFamilyService(): bool
    {
        return $this->agenda?->title === 'Erediensten'
            && preg_match('/^\s*(rouw|huwelijks|trouw)dienst\b/i', (string) $this->title) === 1;
    }

    /**
     * Eindtijd, of anderhalf uur na de start als die ontbreekt.
     */
    public function endsAt(): Carbon
    {
        return $this->end_date?->greaterThan($this->start_date)
            ? $this->end_date->copy()
            : $this->start_date->copy()->addMinutes(90);
    }
}
