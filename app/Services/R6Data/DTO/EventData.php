<?php

namespace App\Services\R6Data\DTO;

class EventData
{
    public function __construct(
        public string $externalId,
        public string $name,
        public string $slug,
        public int $year,

        public ?string $startDate,
        public ?string $endDate,

        public string $type,
        public ?string $tier,

        public bool $international,
        public int $competitiveLevel,

        public ?string $regionCode,

        public string $sourceName,
        public ?string $sourceUrl = null,
    ) {
    }
}