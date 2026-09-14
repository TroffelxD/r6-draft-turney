<?php

use App\Models\DraftOffer;
use App\Models\DraftSlot;
use App\Models\Event;
use App\Models\EventTeam;
use App\Models\EventTeamPlayer;
use App\Models\Player;
use App\Models\Role;
use App\Models\Team;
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
            'event_id' => $event->id, 'team_id' => $team->id, 'overall_rating' => 90,
        ]);
        for ($playerNumber = 1; $playerNumber <= 5; $playerNumber++) {
            $player = Player::create(['nickname' => "Player {$teamNumber}-{$playerNumber}"]);
            $eventTeam->players()->create([
                'player_id' => $player->id, 'status' => 'starter', 'is_igl' => true,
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

test('all five slots can be drafted and the player draft then closes', function () {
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
            ->assertJsonPath('draft.status', $index === 4 ? 'players_complete' : 'active');
    }

    $this->getJson("/api/drafts/{$this->draftId}/offer")->assertUnprocessable();
    $this->postJson("/api/drafts/{$this->draftId}/reroll")->assertUnprocessable();
});
