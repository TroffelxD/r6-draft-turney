<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draft extends Model
{
    protected $fillable = [
        'status',
        'phase',
        'difficulty',
        'max_rerolls',
        'rerolls_used',
        'current_round',
        'include_t2',
    ];

    protected $casts = [
        'max_rerolls' => 'integer',
        'rerolls_used' => 'integer',
        'current_round' => 'integer',
        'include_t2' => 'boolean',
    ];

    public function picks(): HasMany
    {
        return $this->hasMany(
            DraftPick::class
        );
    }

    /** Some event rosters also list the coach as a stand-in. */
    public function coachStandInIds(): array
    {
        $coach = $this->picks()->where('pick_type', 'coach')
            ->with('eventTeamCoach.coach')->first()?->eventTeamCoach;
        if (! $coach?->coach) {
            return [];
        }

        return EventTeamPlayer::where('event_team_id', $coach->event_team_id)
            ->whereHas('player', fn ($query) => $query->whereRaw(
                'LOWER(nickname) = LOWER(?)', [$coach->coach->nickname]
            ))->pluck('player_id')->all();
    }

    public function offers(): HasMany
    {
        return $this->hasMany(
            DraftOffer::class
        );
    }

    public function rerolls(): HasMany
    {
        return $this->hasMany(
            DraftReroll::class
        );
    }
}