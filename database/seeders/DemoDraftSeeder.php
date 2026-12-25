<?php

namespace Database\Seeders;

use App\Models\Coach;
use App\Models\Event;
use App\Models\EventTeam;
use App\Models\Player;
use App\Models\Role;
use App\Models\Team;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDraftSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo data is for local use only.');
        }
        DB::transaction(function () {
            if (Event::where('slug', 'demo-invitational')->exists()) {
                return;
            }
            $this->call([RoleSeeder::class, DraftSlotSeeder::class]);
            $roles = Role::whereIn('slug', ['entry', 'flex', 'support', 'igl'])->get();
            $event = Event::create(['name' => 'Demo Invitational', 'slug' => 'demo-invitational', 'year' => 2026, 'type' => 'invitational', 'competitive_level' => 1]);
            for ($i = 1; $i <= 16; $i++) {
                $team = Team::create(['name' => "Demo Team {$i}"]);
                $roster = EventTeam::create(['event_id' => $event->id, 'team_id' => $team->id, 'overall_rating' => 85 + $i % 10]);
                $coach = Coach::create(['nickname' => "Demo Coach {$i}"]);
                $roster->coaches()->create(['coach_id' => $coach->id, 'role' => 'coach', 'overall_rating' => 87, 'strategy_rating' => 88, 'adaptability_rating' => 86, 'map_pool_rating' => 87]);
                for ($j = 1; $j <= 5; $j++) {
                    $player = Player::create(['nickname' => "Demo-{$i}-{$j}"]);
                    $rating = 80 + ($i + $j) % 16;
                    $member = $roster->players()->create(['player_id' => $player->id, 'status' => 'starter', 'is_igl' => $j === 5, 'overall_rating' => $rating, 'entry_rating' => $rating, 'flex_rating' => $rating - 1, 'support_rating' => $rating - 2, 'igl_rating' => $j === 5 ? 96 : 65]);
                    foreach ($roles as $role) {
                        if ($role->slug === 'igl' && $j !== 5) {
                            continue;
                        }
                        $member->roles()->create(['role_id' => $role->id, 'is_eligible' => true, 'rating' => $rating]);
                    }
                }
            }
        });
    }
}
