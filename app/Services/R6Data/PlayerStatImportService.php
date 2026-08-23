<?php

namespace App\Services\R6Data;

use App\Models\Event;
use App\Models\EventTeamPlayer;
use App\Models\Player;
use App\Models\PlayerEventStat;

class PlayerStatImportService
{
    public function import(
        Event $event,
        array $stats,
        string $source
    ): void {
        foreach ($stats as $data) {

            if (empty($data['nickname'])) {
                continue;
            }

            $player = Player::query()
                ->whereRaw(
                    'LOWER(nickname) = ?',
                    [mb_strtolower($data['nickname'])]
                )
                ->first();

            if (!$player) {
                continue;
            }

            $eventTeamPlayer = EventTeamPlayer::query()
                ->where('player_id', $player->id)
                ->whereHas(
                    'eventTeam',
                    function ($query) use ($event) {
                        $query->where(
                            'event_id',
                            $event->id
                        );
                    }
                )
                ->first();

            if (!$eventTeamPlayer) {
                continue;
            }

            PlayerEventStat::updateOrCreate(
                [
                    'event_team_player_id' =>
                        $eventTeamPlayer->id,
                ],
                [
                    'matches' =>
                        $data['matches'] ?? 0,

                    'maps' =>
                        $data['maps'] ?? 0,

                    'rounds' =>
                        $data['rounds'] ?? 0,

                    'kills' =>
                        $data['kills'] ?? null,

                    'deaths' =>
                        $data['deaths'] ?? null,

                    'assists' =>
                        $data['assists'] ?? null,

                    'kd' =>
                        $data['kd'] ?? null,

                    'kpr' =>
                        $data['kpr'] ?? null,

                    'dpr' =>
                        $data['dpr'] ?? null,

                    'entry_kills' =>
                        $data['entry_kills'] ?? null,

                    'entry_deaths' =>
                        $data['entry_deaths'] ?? null,

                    'entry_balance' =>
                        $data['entry_balance'] ?? null,

                    'plants' =>
                        $data['plants'] ?? null,

                    'clutches' =>
                        $data['clutches'] ?? null,

                    'kost' =>
                        $data['kost'] ?? null,

                    'survival_rate' =>
                        $data['survival_rate'] ?? null,

                    'headshot_percentage' =>
                        $data['headshot_percentage'] ?? null,

                    'source_rating' =>
                        $data['rating'] ?? null,

                    'rating_system' =>
                        $data['rating_system'] ?? null,

                    'source_name' =>
                        $source,

                    'source_url' =>
                        $data['source_url'] ?? null,
                ]
            );

            $eventTeamPlayer->update([
                'stats_available' => true,
            ]);
        }
    }
}