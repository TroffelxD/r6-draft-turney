<?php

namespace App\Services\R6Data\Importers;

use App\Services\R6Data\Contracts\R6DataProvider;
use App\Services\R6Data\DTO\EventData;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class JsonProvider implements R6DataProvider
{
    private array $loadedFiles = [];

    public function name(): string
    {
        return 'json';
    }

    public function events(int $year): array
    {
        $path = storage_path(
            "app/r6-data/normalized/{$year}"
        );

        if (!File::exists($path)) {
            throw new RuntimeException(
                "R6 data directory does not exist: {$path}"
            );
        }

        $files = File::files($path);

        if (count($files) === 0) {
            throw new RuntimeException(
                "No JSON files found in: {$path}"
            );
        }

        $events = [];

        foreach ($files as $file) {

            if ($file->getExtension() !== 'json') {
                continue;
            }

            $json = json_decode(
                File::get($file->getPathname()),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            if (!isset($json['event'])) {
                throw new RuntimeException(
                    "Missing 'event' key in {$file->getFilename()}"
                );
            }

            $event = $json['event'];

            if (
                !isset($event['external_id']) ||
                !isset($event['name']) ||
                !isset($event['type'])
            ) {
                throw new RuntimeException(
                    "Invalid event data in {$file->getFilename()}"
                );
            }

            $externalId = (string) $event['external_id'];

            $this->loadedFiles[$externalId] = $json;

            $events[] = new EventData(
                externalId: $externalId,

                name: $event['name'],

                slug: $event['slug']
                    ?? Str::slug($event['name'] . '-' . $year),

                year: (int) ($event['year'] ?? $year),

                startDate: $event['start_date'] ?? null,

                endDate: $event['end_date'] ?? null,

                type: $event['type'],

                tier: $event['tier'] ?? null,

                international: (bool) (
                    $event['international'] ?? false
                ),

                competitiveLevel: (int) (
                    $event['competitive_level'] ?? 1
                ),

                regionCode: $event['region'] ?? null,

                sourceName: $event['source_name'] ?? 'json',

                sourceUrl: $event['source_url'] ?? null,
            );
        }

        return $events;
    }

    public function rosters(EventData $event): array
    {
        return $this->loadedFiles[
            $event->externalId
        ]['teams'] ?? [];
    }

    public function playerStats(EventData $event): array
    {
        return $this->loadedFiles[
            $event->externalId
        ]['player_stats'] ?? [];
    }
}