<?php

use App\Models\Coach;
use App\Models\Draft;
use App\Models\DraftOffer;
use App\Models\DraftSlot;
use App\Models\Event;
use App\Models\EventTeam;
use App\Models\EventTeamPlayer;
use App\Models\Player;
use App\Models\Role;
use App\Models\Team;
use App\Services\Draft\SubstitutePoolService;
use App\Services\R6Data\Roles\PlayerRoleSyncService;
use Database\Seeders\DraftSlotSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->seed([RoleSeeder::class, DraftSlotSeeder::class]);

    $event = Event::create([
        'name' => 'Test Invitational', 'slug' => 'test-invitational',
        'year' => 2026, 'type' => 'invitational', 'competitive_level' => 1,
    ]);

    for ($teamNumber = 1; $teamNumber <= 7; $teamNumber++) {
        $team = Team::create(['name' => "Team {$teamNumber}"]);
        $eventTeam = EventTeam::create([
            'event_id' => $event->id, 'team_id' => $team->id, 'overall_rating' => 90, 'logo_url' => 'https://cdn.siege.gg/example.png',
        ]);
        $coach = Coach::create(['nickname' => "Coach {$teamNumber}"]);
        $eventTeam->coaches()->create(['coach_id' => $coach->id, 'overall_rating' => 90, 'role' => 'coach']);
        for ($playerNumber = 1; $playerNumber <= 5; $playerNumber++) {
            $player = Player::create(['nickname' => "Player {$teamNumber}-{$playerNumber}"]);
            $eventTeam->players()->create([
                'player_id' => $player->id, 'portrait_url' => 'https://cdn.siege.gg/player.png', 'status' => 'starter', 'is_igl' => true,
                'overall_rating' => 90, 'entry_rating' => 90, 'flex_rating' => 85,
                'support_rating' => 80, 'igl_rating' => 75,
            ]);
        }
    }

    $this->draftId = $this->postJson('/api/drafts', ['difficulty' => 'easy'])
        ->assertCreated()->json('draft.id');
    $this->slotId = DraftSlot::where('slug', 'entry_1')->firstOrFail()->id;
});

test('offers return a stable persisted id and the fields used by the frontend', function () {
    $offer = $this->getJson("/api/drafts/{$this->draftId}/offer")
        ->assertSuccessful()
        ->assertJsonPath('offer.team_rating', 90)
        ->assertJsonPath('offer.team.logo_url', 'https://cdn.siege.gg/example.png')
        ->assertJsonPath('offer.players.0.portrait_url', 'https://cdn.siege.gg/player.png')
        ->assertJsonCount(5, 'offer.players')
        ->assertJsonStructure(['offer' => ['id', 'round', 'event_team_id', 'team', 'event', 'players'], 'roll_candidates'])
        ->json('offer');

    expect(DraftOffer::findOrFail($offer['id'])->event_team_id)->toBe($offer['event_team_id']);
    $this->getJson("/api/drafts/{$this->draftId}/offer")
        ->assertSuccessful()->assertJsonPath('offer.id', $offer['id']);
    expect(DraftOffer::where('draft_id', $this->draftId)->count())->toBe(1);

    $this->postJson("/api/drafts/{$this->draftId}/pick", [
        'draft_offer_id' => $offer['id'],
        'event_team_player_id' => $offer['players'][0]['event_team_player_id'],
        'draft_slot_id' => $this->slotId,
    ])->assertSuccessful()->assertJsonPath('draft.round', 2)->assertJsonPath('draft.players_drafted', 1);

    expect(DraftOffer::findOrFail($offer['id'])->used)->toBeTrue();
    $this->getJson("/api/drafts/{$this->draftId}/slots")
        ->assertSuccessful()->assertJsonPath('slots.0.filled', true);
});

test('rerolls replace the offer and reject the previous id', function () {
    $old = $this->getJson("/api/drafts/{$this->draftId}/offer")->assertSuccessful()->json('offer');
    $new = $this->postJson("/api/drafts/{$this->draftId}/reroll")
        ->assertSuccessful()->assertJsonPath('draft.rerolls_remaining', 7)->json('offer');

    expect($new['id'])->not->toBe($old['id']);
    expect($new['event_team_id'])->not->toBe($old['event_team_id']);
    expect(DraftOffer::findOrFail($old['id'])->rerolled)->toBeTrue();

    $this->postJson("/api/drafts/{$this->draftId}/pick", [
        'draft_offer_id' => $old['id'],
        'event_team_player_id' => $old['players'][0]['event_team_player_id'],
        'draft_slot_id' => $this->slotId,
    ])->assertUnprocessable();

    $this->postJson("/api/drafts/{$this->draftId}/pick", [
        'draft_offer_id' => $new['id'],
        'event_team_player_id' => $new['players'][0]['event_team_player_id'],
        'draft_slot_id' => $this->slotId,
    ])->assertSuccessful();
});

test('picks require an offer from this draft and a player from that offer', function () {
    $offer = $this->getJson("/api/drafts/{$this->draftId}/offer")->json('offer');
    $payload = [
        'event_team_player_id' => $offer['players'][0]['event_team_player_id'],
        'draft_slot_id' => $this->slotId,
    ];
    $this->postJson("/api/drafts/{$this->draftId}/pick", $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('draft_offer_id');

    $otherDraft = $this->postJson('/api/drafts', ['difficulty' => 'easy'])->json('draft.id');
    $this->postJson("/api/drafts/{$otherDraft}/pick", $payload + ['draft_offer_id' => $offer['id']])
        ->assertUnprocessable();

    $payload['event_team_player_id'] = EventTeam::where('id', '!=', $offer['event_team_id'])
        ->firstOrFail()->players()->firstOrFail()->id;
    $this->postJson("/api/drafts/{$this->draftId}/pick", $payload + ['draft_offer_id' => $offer['id']])
        ->assertUnprocessable();
});

test('five starters, a coach and two substitutes complete a draft', function () {
    // Explicit support eligibility supplements the rating-based entry/flex roles.
    $support = Role::where('slug', 'support')->firstOrFail();
    foreach (EventTeamPlayer::all() as $player) {
        $player->roles()->create(['role_id' => $support->id, 'is_eligible' => true, 'rating' => 80]);
    }

    foreach (DraftSlot::orderBy('sort_order')->get() as $index => $slot) {
        $offer = $this->getJson("/api/drafts/{$this->draftId}/offer")->assertSuccessful()->json('offer');
        $this->postJson("/api/drafts/{$this->draftId}/pick", [
            'draft_offer_id' => $offer['id'],
            'event_team_player_id' => $offer['players'][0]['event_team_player_id'],
            'draft_slot_id' => $slot->id,
        ])->assertSuccessful()->assertJsonPath('draft.players_drafted', $index + 1)
            ->assertJsonPath('draft.status', 'active')
            ->assertJsonPath('draft.phase', $index === 4 ? 'coach' : 'players');
    }

    $this->getJson("/api/drafts/{$this->draftId}/offer")->assertUnprocessable();
    $this->postJson("/api/drafts/{$this->draftId}/reroll")->assertUnprocessable();
    $this->getJson("/api/drafts/{$this->draftId}/slots")->assertOk()
        ->assertJsonCount(5, 'slots')
        ->assertJsonPath('slots.0.player.overall_rating', 90);

    $coach = $this->getJson("/api/drafts/{$this->draftId}/coach-offer")->assertOk()->json('offer');
    $this->postJson("/api/drafts/{$this->draftId}/coach-pick", [
        'draft_offer_id' => $coach['id'],
        'event_team_coach_id' => $coach['coaches'][0]['event_team_coach_id'],
    ])->assertSuccessful()->assertJsonPath('draft.phase', 'substitute_1');

    foreach (['substitute_2', 'completed'] as $phase) {
        $offer = $this->getJson("/api/drafts/{$this->draftId}/substitute-offer")->assertOk()->json('offer');
        $this->postJson("/api/drafts/{$this->draftId}/substitute-pick", [
            'draft_offer_id' => $offer['id'],
            'event_team_player_id' => $offer['players'][0]['event_team_player_id'],
        ])->assertSuccessful()->assertJsonPath('draft.phase', $phase);
    }
    $this->getJson("/api/drafts/{$this->draftId}")->assertOk()
        ->assertJsonPath('draft.status', 'completed')
        ->assertJsonCount(2, 'draft.substitutes');
});

test('role sync keeps profile data separate from draft suggestions and handles all four slots', function () {
    $player = EventTeamPlayer::firstOrFail();
    $sync = app(PlayerRoleSyncService::class);
    $player->update([
        'primary_role' => 'entry',
        'secondary_role' => 'flex',
        'is_igl' => false,
        'role_source' => 'profile',
        'role_source_url' => 'https://example.com/roster',
        'draft_role' => 'support',
    ]);
    $sync->sync($player);
    $rows = $player->roles()->with('role')->get()->keyBy('role.slug');
    expect($rows)->toHaveCount(4)
        ->and($rows['entry']->is_primary)->toBeTrue()
        ->and($rows['entry']->confidence)->toBe('medium')
        ->and($rows['flex']->is_secondary)->toBeTrue()
        ->and($rows['support']->is_eligible)->toBeTrue()
        ->and($rows['support']->source)->toBe('draft_fit')
        ->and($rows['igl']->is_eligible)->toBeFalse();
    $player->update(['draft_role' => 'igl']);
    $sync->sync($player);
    expect($rows['support']->refresh()->is_eligible)->toBeFalse()
        ->and($rows['igl']->refresh()->is_eligible)->toBeTrue()
        ->and($player->fresh()->is_igl)->toBeFalse();
});

test('a picked coach cannot also appear as a stand-in from that roster', function () {
    $draft = Draft::findOrFail($this->draftId);
    $team = EventTeam::firstOrFail();
    $coach = $team->coaches()->firstOrFail();
    $player = Player::create(['nickname' => strtoupper($coach->coach->nickname)]);
    $team->players()->create(['player_id' => $player->id, 'status' => 'substitute', 'overall_rating' => 80]);
    $draft->picks()->create(['event_team_coach_id' => $coach->id, 'pick_type' => 'coach', 'pick_number' => 6]);
    $pool = app(SubstitutePoolService::class)->eligiblePlayers($draft, $team);
    expect($pool)->toHaveCount(5)
        ->and($pool->pluck('player_id')->all())->not->toContain($player->id);
});
