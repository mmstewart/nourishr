<?php

namespace App\Services;

use App\Models\NutritionEntry;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Looks up serving sizes for a logged food from USDA FoodData Central
 * (by fdc_id) or Open Food Facts (by barcode).
 *
 * Results are cached for a day, since a food's portions don't change and
 * USDA keys are rate limited. Any API failure falls back to 100 g, so a
 * slow or broken API never breaks the page.
 */
class ServingOptionsService
{
    private const TIMEOUT_SECONDS = 5;

    private const CACHE_TTL_HOURS = 24;

    public function for(NutritionEntry $entry): array
    {
        if ($entry->fdc_id) {
            return $this->usda((string) $entry->fdc_id);
        }

        if ($entry->barcode) {
            return $this->openFoodFacts($entry->barcode);
        }

        // Entries saved before fdc_id/barcode existed have no source to look up.
        return [$this->default()];
    }

    public function usda(string $fdcId): array
    {
        if (! ctype_digit($fdcId)) {
            return [$this->default()];
        }

        return $this->remember("serving-options:usda:{$fdcId}", function () use ($fdcId) {
            $data = $this->fetch("https://api.nal.usda.gov/fdc/v1/food/{$fdcId}", [
                'api_key' => config('services.usda.key'),
            ]);

            if ($data === null) {
                return null;
            }

            $options = [$this->default()];

            foreach ($data['foodPortions'] ?? [] as $portion) {
                $options[] = $this->option(
                    isset($portion['portionDescription']) ? strtolower($portion['portionDescription']) : null,
                    $portion['gramWeight'] ?? null,
                );
            }

            foreach ($data['foodMeasures'] ?? [] as $measure) {
                $options[] = $this->option($measure['disseminationText'] ?? null, $measure['gramWeight'] ?? null);
            }

            if (isset($data['servingSize'], $data['householdServingFullText'])) {
                $options[] = $this->option(strtolower($data['householdServingFullText']), $data['servingSize']);
            }

            return $this->clean($options);
        });
    }

    public function openFoodFacts(string $barcode): array
    {
        if (! ctype_digit($barcode)) {
            return [$this->default()];
        }

        return $this->remember("serving-options:off:{$barcode}", function () use ($barcode) {
            $data = $this->fetch("https://world.openfoodfacts.org/api/v0/product/{$barcode}.json");

            if ($data === null) {
                return null;
            }

            $product = $data['product'] ?? [];

            $options = [$this->default()];

            if (! empty($product['serving_size'])) {
                $options[] = $this->option($product['serving_size'], $product['serving_quantity'] ?? 100);
            }

            return $this->clean($options);
        });
    }

    /**
     * GET a JSON API, returning null on timeouts, connection errors, or error responses.
     */
    private function fetch(string $url, array $query = []): ?array
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get($url, $query);
        } catch (ConnectionException $e) {
            Log::warning('Serving options lookup failed', ['url' => $url, 'error' => $e->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('Serving options lookup returned an error', ['url' => $url, 'status' => $response->status()]);

            return null;
        }

        $json = $response->json();

        return is_array($json) ? $json : null;
    }

    /**
     * Cache successful lookups only, so a temporary API failure isn't remembered for a day.
     */
    private function remember(string $key, callable $lookup): array
    {
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return $cached;
        }

        $options = $lookup();

        if ($options === null) {
            return [$this->default()];
        }

        Cache::put($key, $options, now()->addHours(self::CACHE_TTL_HOURS));

        return $options;
    }

    private function option(?string $label, mixed $gramWeight): ?array
    {
        $label = trim((string) $label);
        $gramWeight = is_numeric($gramWeight) ? (float) $gramWeight : 0.0;

        if ($label === '' || $gramWeight <= 0) {
            return null;
        }

        return ['label' => $label, 'gramWeight' => $gramWeight];
    }

    /**
     * Drop incomplete options and duplicate labels, keeping the first of each.
     */
    private function clean(array $options): array
    {
        return collect($options)
            ->filter()
            ->unique('label')
            ->values()
            ->all();
    }

    private function default(): array
    {
        return ['label' => '100g', 'gramWeight' => 100];
    }
}
