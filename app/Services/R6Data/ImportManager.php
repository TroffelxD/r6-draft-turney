<?php

namespace App\Services\R6Data;

use App\Services\R6Data\Contracts\R6DataProvider;

class ImportManager
{
    /**
     * @param R6DataProvider[] $providers
     */
    public function __construct(
        private array $providers
    ) {
    }

    public function importYear(
        int $year,
        ?callable $logger = null
    ): array {
        $result = [
            'events' => 0,
            'rosters' => 0,
            'stats' => 0,
        ];

        foreach ($this->providers as $provider) {

            if ($logger !== null) {
                $logger(
                    "Provider: {$provider->name()}"
                );
            }

            $events = $provider->events($year);

            if ($logger !== null) {
                $logger(
                    'Events found: ' . count($events)
                );
            }

            foreach ($events as $eventData) {

                $storedEvent = app(
                    EventImportService::class
                )->import($eventData);

                $result['events']++;

                $rosters = $provider->rosters(
                    $eventData
                );

                if ($logger !== null) {
                    $logger(
                        $eventData->name
                        . ': '
                        . count($rosters)
                        . ' teams'
                    );
                }

                app(
                    RosterImportService::class
                )->import(
                    $storedEvent,
                    $rosters,
                    $provider->name()
                );

                $result['rosters'] += count($rosters);

                $stats = $provider->playerStats(
                    $eventData
                );

                if (!empty($stats)) {

                    app(
                        PlayerStatImportService::class
                    )->import(
                        $storedEvent,
                        $stats,
                        $provider->name()
                    );

                    $result['stats'] += count($stats);
                }
            }
        }

        return $result;
    }
}