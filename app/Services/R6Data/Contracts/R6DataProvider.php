<?php

namespace App\Services\R6Data\Contracts;

use App\Services\R6Data\DTO\EventData;

interface R6DataProvider
{
    public function name(): string;

    /**
     * @return EventData[]
     */
    public function events(int $year): array;

    public function rosters(EventData $event): array;

    public function playerStats(EventData $event): array;
}