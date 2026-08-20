<?php

namespace App\Enums;

enum EventType: string
{
    case Invitational = 'invitational';

    case Major = 'major';

    case RegionalStage = 'regional_stage';

    case RegionalFinal = 'regional_final';

    case ProLeagueFinal = 'pro_league_final';

    case Gamers8 = 'gamers8';

    case EWC = 'ewc';

    case Qualifier = 'qualifier';

    case Other = 'other';
}