<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /** Alleen in deze agenda's staan kerkdiensten */
    public const SERVICE_AGENDAS = ['Erediensten', 'Kerktijden'];

    /** Agendapunten met een van deze woorden in de titel zijn geen dienst, ook niet in de agenda 'Erediensten' */
    private const NOT_A_SERVICE = [
        'vereniging', 'collectemunten', 'kibi', 'catechisatie', 'catechese', 'psalmzang', 'stemming',
    ];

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
     * Agendapunten die in het beheer als dienst getoond worden. Ruimer dan isChurchService():
     * ook rouw- en huwelijksdiensten en bezinningsuren horen erbij.
     */
    public function scopeForServices(Builder $query): void
    {
        $query->whereHas('agenda', fn (Builder $query) => $query->whereIn('title', self::SERVICE_AGENDAS));

        foreach (self::NOT_A_SERVICE as $word) {
            $query->where('agenda_items.title', 'not like', "%{$word}%");
        }
    }

    /**
     * Of dit agendapunt een kerkdienst is.
     *
     * De agenda 'Kerktijden' bevat alleen diensten. In 'Erediensten' staan ook
     * verenigingsavonden; daar herkennen we een dienst aan de voorganger in de titel.
     */
    public function isChurchService(): bool
    {
        return match ($this->agenda?->title) {
            'Kerktijden' => true,
            'Erediensten' => preg_match(
                '/^\s*(ds|dr|drs|prof|kand|kandidaat|eerw|eerwaarde|leesdienst|nog niet bekend)\b/i',
                (string) $this->title,
            ) === 1,
            default => false,
        };
    }
}
