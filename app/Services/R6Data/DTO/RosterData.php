<?php

namespace App\Services\R6Data\DTO;

final readonly class RosterData
{
    public function __construct(
        public string $teamName,

        public array $starters,

        public array $substitutes = [],

        public array $coaches = [],

        public ?string $region = null,

        public ?string $sourceUrl = null,
    ) {
    }
}