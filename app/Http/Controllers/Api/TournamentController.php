<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use App\Models\EventTeam;
use Illuminate\Http\JsonResponse;

class TournamentController extends Controller
{
    public function __invoke(Draft $draft): JsonResponse
    {
        abort_unless($draft->status === 'completed', 409, 'Finish the draft first.');

        $picks = $draft->picks()->with([
            'eventTeamPlayer.player', 'eventTeamPlayer.eventTeam.event', 'eventTeamPlayer.eventTeam.team',
            'eventTeamCoach.eventTeam.event', 'eventTeamCoach.eventTeam.team', 'draftSlot.requiredRole', 'eventTeamCoach.coach',
        ])->get();
        $coach = $picks->firstWhere('pick_type', 'coach')?->eventTeamCoach;
        $players = $picks->where('pick_type', 'player')->map(function ($pick) {
            $player = $pick->eventTeamPlayer;
            $role = $pick->draftSlot->requiredRole->slug;

            return [
                'name' => $player->player->nickname,
                'role' => $role,
                'team' => $player->event_team_id,
                'origin' => $this->origin($player->eventTeam),
                'rating' => $player->overall_rating ?? 85,
                'fit' => $player->{$role.'_rating'} ?? $player->overall_rating,
            ];
        })->values();
        abort_unless($players->count() === 5 && $coach, 409, 'Incomplete lineup.');

        $events = EventTeam::with(['event:id,name,year', 'team:id,name', 'players.player:id,nickname', 'coaches.coach:id,nickname'])
            ->whereHas('event', fn ($query) => $query->whereIn('slug', [
                'six-invitational-2025', 'six-invitational-2026',
            ]))
            ->get()->groupBy('event_id')->filter(fn ($teams) => $teams->count() >= 5)
            ->map(fn ($teams) => [
                'id' => $teams->first()->event_id,
                'name' => $teams->first()->event->name,
                'year' => $teams->first()->event->year,
                'teams' => $teams->map(fn ($team) => [
                    'name' => $team->displayName(),
                    'rating' => $team->overall_rating ?? 85,
                    'pool' => $team->map_pool_rating ?? 85,
                    'logo' => $team->logo_url,
                    'coaches' => $team->coaches->pluck('coach.nickname')->filter()->values(),
                    'roster' => $team->players->where('status', 'starter')->take(5)
                        ->map(fn ($slot) => [
                            'name' => $slot->player->nickname,
                            'rating' => $slot->overall_rating ?? 85,
                            'role' => $slot->draft_role,
                            'fit' => $slot->{$slot->draft_role.'_rating'} ?? $slot->overall_rating,
                        ])->values(),
                ])->values(),
            ])->sortByDesc('year')->values();

        // Historical opponents only. Keep the active draft pool unchanged.
        $events->push(json_decode(
            file_get_contents(resource_path('data/si2023.json')),
            true,
            flags: JSON_THROW_ON_ERROR
        ));

        return response()->json([
            'players' => $players,
            'coach' => ['origin' => $this->origin($coach->eventTeam), 'name' => $coach->coach->nickname, 'rating' => $coach->overall_rating ?? 85],
            'events' => $events,
        ]);
    }

    private function origin(EventTeam $team): array
    {
        return [
            'team' => $team->displayName(),
            'event' => $team->event->name,
            'year' => $team->event->year,
        ];
    }
}
