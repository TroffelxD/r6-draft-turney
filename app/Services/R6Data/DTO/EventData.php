<?php

namespace App\Services\R6Data\DTO;

final readonly class EventData
{
    public function __construct(
        public string $name,
        public string $slug,

        public int $year,

        public ?string $startDate,
        public ?string $endDate,

        public string $type,

        public ?string $tier,

        public bool $international,

        public int $competitiveLevel,

        public string $sourceName,

        public ?string $sourceUrl = null,
    ) {
    }
}