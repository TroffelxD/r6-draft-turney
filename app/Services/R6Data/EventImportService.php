<?php

namespace App\Services\R6Data;

use App\Models\Event;
use App\Models\ExternalIdentity;
use App\Models\Region;
use App\Services\R6Data\DTO\EventData;

class EventImportService
{
    public function import(EventData $data): Event
    {
        $identity = ExternalIdentity::query()
            ->where('source', $data->sourceName)
            ->where('entity_type', 'event')
            ->where('external_id', $data->externalId)
            ->first();

        if ($identity) {
            return Event::findOrFail($identity->entity_id);
        }

        $region = null;

        if ($data->regionCode !== null) {
            $region = Region::where(
                'code',
                $data->regionCode
            )->first();
        }

        $event = Event::updateOrCreate(
            [
                'slug' => $data->slug,
            ],
            [
                'name' => $data->name,
                'year' => $data->year,
                'start_date' => $data->startDate,
                'end_date' => $data->endDate,
                'type' => $data->type,
                'tier' => $data->tier,
                'region_id' => $region?->id,
                'is_international' => $data->international,
                'competitive_level' => $data->competitiveLevel,
                'rating_weight' => config(
                    'r6.event_weights.' . $data->type,
                    1.00
                ),
                'source_name' => $data->sourceName,
                'source_url' => $data->sourceUrl,
            ]
        );

        ExternalIdentity::updateOrCreate(
            [
                'source' => $data->sourceName,
                'entity_type' => 'event',
                'external_id' => $data->externalId,
            ],
            [
                'entity_id' => $event->id,
                'external_name' => $data->name,
                'external_url' => $data->sourceUrl,
            ]
        );

        return $event;
    }
}