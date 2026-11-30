<?php

namespace App\Services;

use App\Enums\Niche;
use App\Models\BlockedPhone;
use App\Models\City;
use App\Models\Lead;

class LeadImporter
{
    private const QUERIES = [
        'petshop' => 'pet shop em %s, SP',
        'restaurante' => 'restaurante em %s, SP',
    ];

    public function __construct(
        private PlacesClient $places,
        private PhoneClassifier $phones,
    ) {}

    /**
     * @return array{created:int, updated:int, skipped_blocked:int}
     */
    public function import(Niche $niche, City $city): array
    {
        $result = ['created' => 0, 'updated' => 0, 'skipped_blocked' => 0];
        $query = sprintf(self::QUERIES[$niche->value], $city->name);

        foreach ($this->places->searchText($query) as $place) {
            if (empty($place['id'])) {
                continue;
            }

            $phone = $this->phones->classify($place['nationalPhoneNumber'] ?? null);

            if ($phone['e164'] && BlockedPhone::where('phone_e164', $phone['e164'])->exists()) {
                $result['skipped_blocked']++;
                continue;
            }

            $lead = Lead::firstOrNew(['place_id' => $place['id']]);
            $isNew = ! $lead->exists;

            // Só campos vindos do Places; status/mensagem/envio nunca são tocados aqui.
            $lead->fill([
                'name' => $place['displayName']['text'] ?? 'Sem nome',
                'address' => $place['formattedAddress'] ?? null,
                'phone_raw' => $place['nationalPhoneNumber'] ?? null,
                'phone_e164' => $phone['e164'],
                'phone_type' => $phone['type'],
                'website' => $place['websiteUri'] ?? null,
                'maps_url' => $place['googleMapsUri'] ?? null,
                'rating' => $place['rating'] ?? null,
                'reviews_count' => $place['userRatingCount'] ?? null,
            ]);

            if ($isNew) {
                $lead->niche = $niche;
                $lead->city_id = $city->id;
            }

            $lead->save();
            $result[$isNew ? 'created' : 'updated']++;
        }

        return $result;
    }
}
