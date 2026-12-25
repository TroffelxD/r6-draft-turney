<?php

namespace App\Services\R6Data;

use App\Models\Event;
use App\Models\ExternalIdentity;
use App\Models\EventTeamPlayer;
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

            $nickname = mb_strtolower(
                trim($data['nickname'])
            );

            $query = EventTeamPlayer::query()
                ->with([
                    'player',
                    'eventTeam.team',
                ])
                ->whereHas(
                    'eventTeam',
                    function ($query) use ($event) {
                        $query->where(
                            'event_id',
                            $event->id
                        );
                    }
                )
                ->when(
                    !empty($data['external_player_id']),
                    fn ($query) => $query->whereIn('player_id', ExternalIdentity::query()
                        ->select('entity_id')->where('source', $source)
                        ->where('entity_type', 'player')->where('external_id', $data['external_player_id'])),
                    fn ($query) => $query->whereHas('player', fn ($players) => $players
                        ->whereRaw('LOWER(nickname) = ?', [$nickname]))
                );

            /*
             * Falls die Stats auch das Team enthalten,
             * zusätzlich damit matchen.
             */
            if (!empty($data['team'])) {

                $teamName = mb_strtolower(
                    trim($data['team'])
                );

                $query->whereHas(
                    'eventTeam.team',
                    function ($query) use ($teamName) {
                        $query->whereRaw(
                            'LOWER(name) = ?',
                            [$teamName]
                        );
                    }
                );
            }

            $eventTeamPlayer = $query->first();

            if (!$eventTeamPlayer) {
                echo "Stat player not matched: "
                    . $data['nickname']
                    . PHP_EOL;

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
                        $data['rating']
                        ?? $data['source_rating']
                        ?? null,

                    'rating_system' =>
                        $data['rating_system']
                        ?? 'unknown',

                    'source_name' =>
                        $data['source_name']
                        ?? $source,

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