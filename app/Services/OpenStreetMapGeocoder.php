<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OpenStreetMapGeocoder
{
    /** @return array<int, array<string, mixed>> */
    public function search(string $query, ?float $latitude = null, ?float $longitude = null): array
    {
        $cacheKey = 'branch-map-search:'.hash('sha256', mb_strtolower(trim($query)).":{$latitude}:{$longitude}");

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($query, $latitude, $longitude): array {
            $parameters = [
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'namedetails' => 1,
                'accept-language' => 'ar,en',
                'countrycodes' => 'sa',
                'dedupe' => 1,
                'limit' => 8,
            ];

            if ($latitude !== null && $longitude !== null) {
                $parameters['viewbox'] = implode(',', [
                    $longitude - 2.5,
                    $latitude + 2.5,
                    $longitude + 2.5,
                    $latitude - 2.5,
                ]);
                $parameters['bounded'] = 0;
            }

            foreach ($this->searchQueries($query) as $searchQuery) {
                $response = $this->client()->get('/search', [
                    ...$parameters,
                    'q' => $searchQuery,
                ]);

                if (! $response->successful()) {
                    continue;
                }

                $results = collect($response->json())
                    ->map(fn (array $result): array => $this->normalize($result))
                    ->filter(fn (array $result): bool => $result['latitude'] !== null && $result['longitude'] !== null)
                    ->values()
                    ->all();

                if ($results !== []) {
                    return $results;
                }
            }

            return [];
        });
    }

    /** @return array<int, string> */
    private function searchQueries(string $query): array
    {
        $words = preg_split('/\s+/u', trim($query), flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $queries = [implode(' ', $words)];

        while (count($words) > 2 && count($queries) < 4) {
            array_pop($words);
            $queries[] = implode(' ', $words);
        }

        return array_values(array_unique(array_filter($queries)));
    }

    /** @return array<string, mixed>|null */
    public function reverse(float $latitude, float $longitude): ?array
    {
        $cacheKey = 'branch-map-reverse:'.round($latitude, 5).':'.round($longitude, 5);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($latitude, $longitude): ?array {
            $response = $this->client()->get('/reverse', [
                'lat' => $latitude,
                'lon' => $longitude,
                'format' => 'jsonv2',
                'addressdetails' => 1,
                'accept-language' => 'ar,en',
            ]);

            return $response->successful() ? $this->normalize($response->json()) : null;
        });
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('services.openstreetmap.url'))
            ->acceptJson()
            ->withUserAgent(config('app.name').'/1.0 ('.config('app.url').')')
            ->connectTimeout(3)
            ->timeout(8)
            ->retry([200, 500], throw: false);
    }

    /** @return array<string, mixed> */
    private function normalize(array $result): array
    {
        $displayName = trim((string) ($result['display_name'] ?? ''));
        $parts = array_pad(preg_split('/[,،]/u', $displayName, 2) ?: [], 2, '');
        [$normalizedName, $normalizedDetails] = $parts;
        [$name, $details] = array_pad(preg_split('/[,،]/u', $displayName, 2) ?: [], 2, '');

        return [
            'id' => (string) ($result['place_id'] ?? hash('sha1', $displayName)),
            'name' => trim($normalizedName),
            'details' => trim($normalizedDetails),
            'address' => $displayName,
            'latitude' => isset($result['lat']) ? (float) $result['lat'] : null,
            'longitude' => isset($result['lon']) ? (float) $result['lon'] : null,
            'type' => $result['type'] ?? null,
        ];
    }
}
