<?php

namespace App\Services\R6Data\Catalog;

use Illuminate\Support\Facades\File;

class EventCatalog
{
    public function year(int $year): array
    {
        $path = storage_path(
            "app/r6-data/catalog/{$year}.json"
        );

        if (! File::exists($path)) {
            return [];
        }

        return json_decode(
            File::get($path),
            true,
            flags: JSON_THROW_ON_ERROR
        );
    }

    public function range(
        int $from,
        int $to
    ): array {

        $events = [];

        for ($year = $from; $year <= $to; $year++) {
            $events = [
                ...$events,
                ...$this->year($year),
            ];
        }

        return $events;
    }
}