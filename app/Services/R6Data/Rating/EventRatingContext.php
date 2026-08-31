<?php

namespace App\Services\R6Data\Rating;

use App\Models\Event;
use App\Models\PlayerEventStat;

class EventRatingContext
{
    public function build(Event $event): array
    {
        $stats = PlayerEventStat::query()
            ->whereHas(
                'eventTeamPlayer.eventTeam',
                fn ($query) =>
                    $query->where('event_id', $event->id)
            )
            ->get();

        return [
            'source_rating' => $this->range(
                $stats->pluck('source_rating')->filter()->map(fn ($v) => (float) $v)->all()
            ),

            'kpr' => $this->range(
                $stats->pluck('kpr')->filter()->map(fn ($v) => (float) $v)->all()
            ),

            'kd' => $this->range(
                $stats->pluck('kd')->filter()->map(fn ($v) => (float) $v)->all()
            ),

            'kost' => $this->range(
                $stats->pluck('kost')->filter()->map(fn ($v) => (float) $v)->all()
            ),

            'survival' => $this->range(
                $stats->pluck('survival_rate')->filter()->map(fn ($v) => (float) $v)->all()
            ),
        ];
    }

    private function range(array $values): array
    {
        if (empty($values)) {
            return [
                'min' => 0.0,
                'max' => 1.0,
                'avg' => 0.5,
            ];
        }

        return [
            'min' => min($values),
            'max' => max($values),
            'avg' => array_sum($values) / count($values),
        ];
    }
}