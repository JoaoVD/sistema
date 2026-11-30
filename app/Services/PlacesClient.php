<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class PlacesClient
{
    private const URL = 'https://places.googleapis.com/v1/places:searchText';

    private const FIELD_MASK = 'places.id,places.displayName,places.formattedAddress,places.nationalPhoneNumber,'
        .'places.websiteUri,places.rating,places.userRatingCount,places.googleMapsUri,nextPageToken';

    /**
     * @return array<int, array>
     */
    public function searchText(string $query, int $maxPages = 3): array
    {
        $places = [];
        $pageToken = null;

        for ($page = 0; $page < $maxPages; $page++) {
            $body = [
                'textQuery' => $query,
                'languageCode' => 'pt-BR',
                'regionCode' => 'BR',
                'pageSize' => 20,
            ];
            if ($pageToken) {
                $body['pageToken'] = $pageToken;
            }

            $response = Http::withHeaders([
                'X-Goog-Api-Key' => (string) config('prospect.google_places_key'),
                'X-Goog-FieldMask' => self::FIELD_MASK,
            ])->timeout(20)->post(self::URL, $body);

            if (! $response->successful()) {
                throw new RuntimeException("Google Places respondeu {$response->status()}: {$response->body()}");
            }

            array_push($places, ...($response->json('places') ?? []));
            $pageToken = $response->json('nextPageToken');

            if (! $pageToken) {
                break;
            }
        }

        return $places;
    }
}
