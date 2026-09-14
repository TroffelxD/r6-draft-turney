# Project cleanup and draft fix (2026-09-14)

The API now uses a single controller at `app/Http/Controllers/Api/DraftController.php`.
The misplaced duplicate at `app/Http/Controllers/DraftController.php` must be removed
when applying these files to an existing checkout. Offers return the persisted
`draft_offers.id`, the team rating and player role data expected by Vue. Picks and
rerolls use the same offer lifecycle, and the UI displays completion after five picks.

After replacing the project files, keep your existing `.env` and database, then run:

```bash
composer install
composer dump-autoload
php artisan optimize:clear
php artisan migrate
npm ci
npm run build
```

The two new migrations retain existing picks and add the missing reroll columns.
Do not use `migrate:fresh` to apply this update. The nullable legacy pick fields
cannot be rolled back to required fields while new-system picks exist.
Start a new draft after updating and reload the browser to use the rebuilt assets.

Verification:

```bash
php artisan test --compact
npm test
```

Verified here: 6 PHP tests (62 assertions), 5 frontend tests, and PHP formatting.
The regular Vite production build could not run in the restricted execution
environment (`spawn EPERM`). Vue script/template compilation passed, but run
`npm run build` locally before using the updated application.

The source archive excludes dependencies, `.env`, Git history, compiled assets,
logs and runtime caches. Historical JSON datasets are included. The remainder of
this README contains the original project background and roadmap; its progress
checklists predate this repair.

---

# R6 Tournament Simulator

A historical Rainbow Six Siege esports draft and tournament simulator built with Laravel.

This README documents the project setup and every major implementation step completed so far, including the historical data model, roles, event snapshots, import pipeline, T1/T2 datasets, and the planned next steps.

---

# Table of Contents

1. Project Goal
2. Core Concept
3. Step 1 – Historical Core Data Model
4. Step 2 – Roles and Rating Structure
5. Step 3 – Historical Team/Event Architecture
6. Step 3A – Event Snapshot System
7. Step 3B – Import Services
8. Step 3C – JSON Data Provider
9. Step 3D – Historical Dataset Structure
10. Regions
11. Tier 1 and Tier 2
12. Current 2025/2026 Dataset Workflow
13. Installation
14. Import Commands
15. Folder Structure
16. Database Overview
17. Draft Concept
18. Coaches and Substitutes
19. Tournament Simulation
20. Rating System
21. Development Roadmap
22. Current Next Step
23. Disclaimer

---

# 1. Project Goal

The project is intended to become a historical Rainbow Six Siege tournament simulator with a draft system.

Users will be able to draft players from different teams, years, events and regions and create unique lineups.

A final draft roster is planned to contain:

```text
5 Players
1 Coach
2 Substitutes
```

Main draft roles:

```text
Entry
Flex
Support
IGL
```

An IGL can also fill another gameplay role.

The simulator will later support:

```text
Group Stage
Double Elimination Playoffs
BO1
BO3
BO5 Grand Final
Map Bans
Map Picks
Map-by-Map Simulation
Historical Teams
Custom Draft Teams
```

---

# 2. Core Concept

The most important architecture decision is:

> A player or team does not have only one yearly version.

Instead, historical snapshots are tied to specific events.

Example:

```text
G2 Esports
│
├── Six Invitational 2025
├── EML Stage 1 2025
├── EML Stage 2 2025
├── Six Invitational 2026
├── EML Kickoff 2026
└── EML Stage 1 2026
```

This is necessary because roster changes can happen several times during one season.

A player can therefore have different ratings for different events.

Example:

```text
Player
│
├── Event A → Rating 94
├── Event B → Rating 101
└── Event C → Rating 106
```

---

# 3. Step 1 – Historical Core Data Model

The first step created the base entities for historical R6 esports data.

Core tables:

```text
countries
regions
teams
team_versions
players
team_version_players
coaches
team_version_coaches
team_version_substitutes
```

## Countries

Suggested fields:

```text
id
name
code
timestamps
```

## Regions

The region model supports historical and current competition structures.

Suggested fields:

```text
id
parent_id
name
code
type
valid_from
valid_until
is_current
timestamps
```

This makes structures like this possible:

```text
APL
├── APAC North
├── Asia
└── Oceania
```

## Teams

`teams` stores the organization itself.

Example:

```text
G2 Esports
TSM
Team Liquid
FaZe Clan
```

The year/event is not stored directly on the team.

## Team Versions

Initially, `team_versions` represented historical team snapshots.

Suggested fields:

```text
team_id
region_id
name
year
season
overall_rating
international_rating
regional_rating
peak_rating
notes
```

Later the project moved toward event-specific snapshots instead of generic yearly snapshots.

## Players

A player exists only once in the permanent player table.

Example:

```text
Beaulo
Spoit
Cyber
Canadian
Pengu
```

Historical performance is stored separately.

## Coaches

Coaches are permanent entities, while historical assignments are stored per team/event snapshot.

## Substitutes

Substitutes are stored separately from the starting roster.

The project is designed around:

```text
5 starters
1 coach
2 substitutes
```

---

# 4. Step 2 – Roles and Rating Structure

The role system was separated into draft roles and game roles.

## Draft Roles

```text
Entry
Flex
Support
IGL
```

## Game Roles

Examples:

```text
Entry
Fragger
Flex
Support
Hard Breach
Soft Breach
Intel
Vertical
Anchor
Roamer
Anti-Entry
```

A flexible role table was preferred over a database ENUM.

Core table:

```text
roles
```

Suggested fields:

```text
id
name
slug
type
description
is_active
```

Role types:

```text
draft
game
custom
```

## Role Ratings

The project introduced:

```text
team_version_player_role_ratings
```

Suggested fields:

```text
team_version_player_id
role_id
rating
proficiency
notes
```

This is more flexible than fixed columns such as:

```text
entry_rating
flex_rating
support_rating
igl_rating
```

## Game Role Mapping

The project also introduced:

```text
team_version_player_game_roles
```

Suggested fields:

```text
team_version_player_id
role_id
priority
```

This allows the same player to have:

```text
Draft Rating:
Entry 109
Flex 103
Support 84
IGL 88

Game Roles:
Entry
Fragger
Flex
```

---

# 5. Step 3 – Historical Team/Event Architecture

The project was changed from yearly team versions to event-specific snapshots.

Instead of:

```text
G2 2020
```

the preferred structure became:

```text
G2 – Six Invitational 2020
G2 – EUL Stage 1 2020
G2 – EUL Stage 2 2020
```

This is more accurate for roster changes.

The main event-based tables introduced were:

```text
events
event_teams
event_team_players
event_team_coaches
player_event_stats
team_event_stats
```

---

# 6. Step 3A – Event Snapshot System

## Events

Table:

```text
events
```

Suggested fields:

```text
id
name
slug
year
start_date
end_date
tier
type
region_id
is_international
draft_eligible
competitive_level
rating_weight
source_name
source_url
timestamps
```

Supported event types can include:

```text
invitational
major
regional_stage
regional_final
regional_kickoff
pro_league_final
gamers8
ewc
qualifier
challenger_series
challenger_circuit
other
```

## Event Teams

Table:

```text
event_teams
```

Suggested fields:

```text
event_id
team_id
region_id
placement
group_placement
matches_played
matches_won
matches_lost
maps_played
maps_won
maps_lost
rounds_won
rounds_lost
overall_rating
attack_rating
defense_rating
map_pool_rating
consistency_rating
data_confidence
roster_verified
stats_verified
source_url
```

## Event Team Players

Table:

```text
event_team_players
```

Suggested fields:

```text
event_team_id
player_id
status
primary_role
secondary_role
is_igl
overall_rating
entry_rating
flex_rating
support_rating
igl_rating
stats_available
```

`status` can be:

```text
starter
substitute
standin
```

## Event Team Coaches

Table:

```text
event_team_coaches
```

Suggested fields:

```text
event_team_id
coach_id
role
overall_rating
strategy_rating
adaptability_rating
map_pool_rating
```

## Player Event Stats

Table:

```text
player_event_stats
```

Suggested fields:

```text
event_team_player_id
matches
maps
rounds
kills
deaths
assists
kd
kpr
dpr
entry_kills
entry_deaths
entry_balance
plants
clutches
kost
survival_rate
headshot_percentage
source_rating
rating_system
source_name
source_url
```

## Team Event Stats

Table:

```text
team_event_stats
```

Suggested fields:

```text
event_team_id
matches
matches_won
matches_lost
maps_won
maps_lost
rounds_won
rounds_lost
match_win_percentage
map_win_percentage
round_win_percentage
source_name
source_url
```

---

# 7. Step 3B – Import Services

The project uses a service-based historical data importer.

Current service structure:

```text
app/
└── Services/
    └── R6Data/
        ├── Contracts/
        │   └── R6DataProvider.php
        ├── DTO/
        │   └── EventData.php
        ├── Importers/
        │   └── JsonProvider.php
        ├── Matching/
        │   ├── TeamMatcher.php
        │   └── PlayerMatcher.php
        ├── ImportManager.php
        ├── EventImportService.php
        ├── RosterImportService.php
        └── PlayerStatImportService.php
```

## R6DataProvider

The provider interface exposes:

```php
public function name(): string;

public function events(int $year): array;

public function rosters(EventData $event): array;

public function playerStats(EventData $event): array;
```

## EventData DTO

Suggested properties:

```text
externalId
name
slug
year
startDate
endDate
type
tier
international
competitiveLevel
regionCode
sourceName
sourceUrl
```

## ImportManager

The `ImportManager` coordinates:

```text
Provider
↓
Events
↓
EventImportService
↓
RosterImportService
↓
PlayerStatImportService
```

The manager returns counts for:

```text
events
rosters
stats
```

## EventImportService

Responsible for:

```text
Creating/updating events
Matching region
Saving source data
Creating external identities
```

## RosterImportService

Responsible for:

```text
Matching team
Creating EventTeam
Matching players
Creating EventTeamPlayer
Saving role/status information
```

## PlayerStatImportService

Responsible for importing player-level event statistics and marking:

```text
stats_available = true
```

---

# 8. Step 3C – JSON Data Provider

The historical data is currently normalized into JSON files before database import.

Folder structure:

```text
storage/
└── app/
    └── r6-data/
        └── normalized/
            ├── 2025/
            └── 2026/
```

The JSON provider reads all `.json` files from:

```text
storage/app/r6-data/normalized/{year}/
```

Example command:

```bash
php artisan r6:import --year=2026
```

## JsonProvider Responsibilities

The provider:

```text
Finds JSON files
Reads event block
Creates EventData DTO
Returns team arrays
Returns player_stats arrays
```

## Important Debugging Fix

The original implementation silently returned an empty array when no files were found.

It was changed so missing folders/files throw an error.

A robust Windows-compatible implementation can use:

```php
$files = glob(
    $path . DIRECTORY_SEPARATOR . '*.json'
);
```

instead of relying only on `File::files()`.

---

# 9. Step 3D – Historical Dataset Structure

Each normalized event file uses:

```json
{
    "event": {},
    "teams": [],
    "player_stats": []
}
```

Example:

```json
{
    "event": {
        "external_id": "example-event",
        "name": "Example Event",
        "slug": "example-event-2026",
        "year": 2026,
        "start_date": "2026-01-01",
        "end_date": "2026-01-10",
        "type": "regional_stage",
        "tier": "A",
        "international": false,
        "competitive_level": 2,
        "region": "EML",
        "source_name": "example",
        "source_url": null
    },
    "teams": [
        {
            "team": "Example Team",
            "placement": 1,
            "region": "EML",
            "verified": true,
            "confidence": "high",
            "players": []
        }
    ],
    "player_stats": []
}
```

The project currently intentionally leaves:

```text
players
player_stats
```

empty until rosters/stats are added.

---

# 10. Regions

The project is intended to support all historical R6 regions.

Current 2026 structure:

```text
NAL
SAL
EML
APL
CNL
```

APL is divided into:

```text
APL
├── APAC North
├── Asia
└── Oceania
```

China is separate:

```text
CNL
```

Historical region records can also include:

```text
Europe
North America
Brazil
Hispanic LATAM
Japan
South Korea
Asia
Oceania
MENA
APAC
```

The region model should preserve historical structures rather than overwriting them.

---

# 11. Tier 1 and Tier 2

## Tier 1

Examples:

```text
Six Invitational
Majors
Esports World Cup
Regional Kickoffs
Regional Stages
Regional Finals
```

## Tier 2

Examples:

```text
Challenger Series
Challenger Circuit
T2 Finals
Regional T2 Leagues
Academy / Development Events
```

The import system uses:

```text
competitive_level = 1
```

for T1 and:

```text
competitive_level = 2
```

for T2.

---

# 12. Current 2025/2026 Dataset Workflow

The project currently has prepared normalized JSON packages for:

```text
2026 T1
2026 T2
2025 T1
2025 T2
```

The workflow is:

```text
Download/extract JSON package
↓
Copy JSON files
↓
storage/app/r6-data/normalized/{year}/
↓
Run import
```

Example:

```bash
php artisan r6:import --year=2026
```

Then:

```bash
php artisan r6:import --year=2025
```

---

# 13. Installation

## Requirements

Recommended:

```text
PHP 8.2+
Composer
Laravel
MySQL / MariaDB
Node.js
npm
```

## Clone

```bash
git clone <repository-url>
cd r6-draft-tourney
```

## PHP Dependencies

```bash
composer install
```

## Frontend Dependencies

```bash
npm install
```

## Environment File

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

## Generate Key

```bash
php artisan key:generate
```

## Database `.env`

Example:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=r6_draft_tourney
DB_USERNAME=root
DB_PASSWORD=
```

## Migrate

```bash
php artisan migrate
```

## Seed

```bash
php artisan db:seed
```

For a clean development database:

```bash
php artisan migrate:fresh --seed
```

Warning:

`migrate:fresh` deletes all database data.

---

# 14. Import Commands

Import one year:

```bash
php artisan r6:import --year=2026
```

Import another year:

```bash
php artisan r6:import --year=2025
```

The importer can also support a range:

```bash
php artisan r6:import --from=2017 --to=2026
```

Useful maintenance commands:

```bash
composer dump-autoload
php artisan optimize:clear
```

Recommended after adding/changing service classes:

```bash
composer dump-autoload
php artisan optimize:clear
php artisan r6:import --year=2026
```

---

# 15. Folder Structure

Current important structure:

```text
app/
├── Console/
│   └── Commands/
│       └── ImportR6Data.php
│
├── Models/
│   ├── Country.php
│   ├── Region.php
│   ├── Team.php
│   ├── TeamVersion.php
│   ├── Player.php
│   ├── Coach.php
│   ├── Event.php
│   ├── EventTeam.php
│   ├── EventTeamPlayer.php
│   ├── EventTeamCoach.php
│   ├── PlayerEventStat.php
│   ├── TeamEventStat.php
│   └── ExternalIdentity.php
│
└── Services/
    └── R6Data/
        ├── Contracts/
        │   └── R6DataProvider.php
        ├── DTO/
        │   └── EventData.php
        ├── Importers/
        │   └── JsonProvider.php
        ├── Matching/
        │   ├── TeamMatcher.php
        │   └── PlayerMatcher.php
        ├── ImportManager.php
        ├── EventImportService.php
        ├── RosterImportService.php
        └── PlayerStatImportService.php

database/
├── migrations/
├── seeders/
│   ├── DatabaseSeeder.php
│   ├── RegionSeeder.php
│   └── RoleSeeder.php

storage/
└── app/
    └── r6-data/
        └── normalized/
            ├── 2025/
            └── 2026/
```

---

# 16. Database Overview

Simplified entity relationship:

```text
Region
│
├── Event
└── Team

Event
│
└── EventTeam
     │
     ├── Team
     ├── Region
     ├── EventTeamPlayer
     │     └── Player
     │           └── PlayerEventStat
     └── EventTeamCoach
           └── Coach
```

Additional helper systems:

```text
ExternalIdentity
Role
TeamEventStat
```

---

# 17. Draft Concept

The draft will present a historical event/team snapshot.

Example:

```text
G2 Esports
Six Invitational 2019
```

Then display the roster.

The user chooses one player.

Draft loop:

```text
Random Event Team
↓
Display Roster
↓
Choose Player
↓
Assign Role
↓
Repeat
```

Final roster:

```text
Entry
Flex
Support
IGL
Fifth flexible slot

Coach
Substitute 1
Substitute 2
```

---

# 18. Coaches and Substitutes

Coach attributes can later include:

```text
Overall
Strategy
Attack
Defense
Adaptability
Map Pool
```

Possible coach effects:

```text
Map Preparation Bonus
Strategic Bonus
Mental Bonus
Adaptation Bonus
```

Substitutes can provide:

```text
Role Coverage
Roster Depth
Flexibility
Emergency Replacement
Specialist Bonuses
```

---

# 19. Tournament Simulation

Planned tournament flow:

```text
Group Stage
↓
Playoffs
↓
Double Elimination
↓
Grand Final
```

Formats:

```text
Group Stage → BO1
Playoffs → BO3
Grand Final → BO5
```

Historical teams can be mixed with a custom draft team.

Example:

```text
Group A

G2 2020
FaZe 2025
Team Falcons 2026
Custom Draft Team
```

---

# 20. Rating System

Ratings range from:

```text
50 – 110
```

Suggested interpretation:

```text
50–59   Very Weak
60–69   Below Average
70–79   Average
80–89   Good
90–99   Elite
100–104 World Class
105–109 Historic Prime
110     Exceptional / GOAT-level event performance
```

A player's rating is event-specific.

Potential rating inputs:

```text
Kills
Deaths
Assists
KD
KPR
DPR
KOST
Entry Kills
Entry Deaths
Entry Balance
Plants
Clutches
Survival
Headshot Percentage
Source Rating
Team Placement
Opponent Strength
Event Strength
Role
```

Competition weighting can later prioritize:

```text
Six Invitational
↓
Major / EWC
↓
Regional Final
↓
Regional Stage
↓
Regional Kickoff
↓
Tier 2
```

---

# 21. Development Roadmap

## Phase 1 – Base Data Model

- [x] Countries
- [x] Regions
- [x] Teams
- [x] Players
- [x] Coaches
- [x] Historical team concepts

## Phase 2 – Roles

- [x] Role table
- [x] Draft roles
- [x] Game roles
- [x] Role rating concept

## Phase 3 – Event Snapshot Model

- [x] Events
- [x] Event teams
- [x] Event team players
- [x] Event team coaches
- [x] Player event stats
- [x] Team event stats

## Phase 4 – Import Infrastructure

- [x] Provider interface
- [x] Event DTO
- [x] JSON provider
- [x] Import manager
- [x] Event import service
- [x] Roster import service
- [x] Player stat import service
- [x] Team matcher
- [x] Player matcher
- [x] External identity system

## Phase 5 – Historical Events

- [x] 2026 T1 dataset structure
- [x] 2026 T2 dataset structure
- [x] 2025 T1 dataset structure
- [x] 2025 T2 dataset structure
- [ ] 2024
- [ ] 2023
- [ ] 2022
- [ ] 2021
- [ ] 2020
- [ ] 2019
- [ ] 2018
- [ ] 2017

## Phase 6 – Real Rosters

- [ ] Starting five for each event
- [ ] Substitutes
- [ ] Coaches
- [ ] Stand-ins
- [ ] Roster changes during events/stages
- [ ] IGL status
- [ ] Primary roles
- [ ] Secondary roles

## Phase 7 – Statistics

- [ ] Event-level player stats
- [ ] Match stats
- [ ] Map stats
- [ ] Historical source normalization

## Phase 8 – Rating Engine

- [ ] 50–110 player rating algorithm
- [ ] Role-specific weights
- [ ] Event strength
- [ ] Regional strength
- [ ] Opponent strength
- [ ] Team placement modifier
- [ ] Prime performance detection

## Phase 9 – Draft Backend

- [ ] Draft creation
- [ ] Random event team selection
- [ ] Player choice
- [ ] Role assignment
- [ ] Rerolls
- [ ] Difficulty
- [ ] Challenges
- [ ] Coach draft
- [ ] Substitute draft

## Phase 10 – Tournament Engine

- [ ] Tournament generation
- [ ] Group seeding
- [ ] Group matches
- [ ] Playoff seeding
- [ ] Double elimination
- [ ] BO1
- [ ] BO3
- [ ] BO5
- [ ] Grand Final

## Phase 11 – Match Engine

- [ ] Team strength
- [ ] Map pool
- [ ] Map bans
- [ ] Attack rating
- [ ] Defense rating
- [ ] Chemistry
- [ ] Coach impact
- [ ] Momentum
- [ ] Random variance

---

# 22. Current Next Step

The project is now ready to move beyond event-only JSON files.

The next major step should be:

> Add real rosters, coaches, substitutes and player statistics to the 2025 and 2026 event snapshots.

Recommended order:

```text
1. 2026 T1 rosters
2. 2026 T2 rosters
3. 2025 T1 rosters
4. 2025 T2 rosters
5. Player event stats
6. Coach/sub data
7. Rating algorithm
```

This step is important because only after real player data exists can the project create actual historical draft cards such as:

```text
G2 Esports – EML Stage 1 2026
Player A – Entry – Rating ?
Player B – Flex – Rating ?
Player C – Support – Rating ?
Player D – IGL – Rating ?
Player E – Entry – Rating ?
Coach – Rating ?
Subs – Ratings ?
```

After that, the draft backend can be implemented.

---

# 23. Disclaimer

This is an unofficial fan-made project.

Rainbow Six Siege, Tom Clancy's Rainbow Six Siege, Ubisoft and related names, logos and trademarks belong to their respective owners.

The project is not affiliated with, endorsed by, sponsored by or officially connected to Ubisoft, BLAST or any esports organization represented by the historical data.
