<?php

declare(strict_types=1);

namespace App\Service;

use Psr\Cache\CacheItemInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Minimal Open Food Facts lookup by barcode.
 *
 * Never throws for transport/API problems: failures are reported as
 * status=error so the sync workflow degrades gracefully (Q5: UNKNOWN).
 */
final class OpenFoodFactsClient
{
    public function __construct(
        private HttpClientInterface $http,
        private CacheInterface $cache,
        private int $timeout = 5,
        private int $ttlFound = 604800, // 7 days
        private int $ttlMissing = 86400, // 1 day
        private int $ttlError = 300, // 5 minutes
        private int $maxAttempts = 3,
        private int $retryBaseSeconds = 1,
    ) {
    }

    /**
     * @return array{allergens: list<string>, status: 'found'|'missing'|'error'}
     *         allergens are normalized tag suffixes (e.g. "milk", "soybeans").
     */
    public function fetchByBarcode(string $barcode): array
    {
        $key = 'off_product_'.preg_replace('/[^a-zA-Z0-9]/', '', $barcode);

        return $this->cache->get($key, function (CacheItemInterface $item) use ($barcode): array {
            $attempt = 0;
            while (true) {
                ++$attempt;
                try {
                    $response = $this->http->request('GET', sprintf(
                        'https://world.openfoodfacts.org/api/v2/product/%s.json?fields=code,product_name,allergens_tags',
                        rawurlencode($barcode),
                    ), [
                        'timeout' => $this->timeout,
                        'headers' => ['User-Agent' => 'EMC-PFE-Restaurant/1.0 (student demo; Agadir)'],
                    ]);

                    $code = $response->getStatusCode();
                    if (404 === $code) {
                        $item->expiresAfter($this->ttlMissing);

                        return ['allergens' => [], 'status' => 'missing'];
                    }
                    if (200 === $code) {
                        $data = $response->toArray(false);
                        $tags = $data['product']['allergens_tags'] ?? null;
                        if (($data['status'] ?? 0) !== 1 || !\is_array($tags) || [] === $tags) {
                            // No allergen data declared: "unverified", not "free of allergens".
                            $item->expiresAfter($this->ttlMissing);

                            return ['allergens' => [], 'status' => 'missing'];
                        }
                        $item->expiresAfter($this->ttlFound);

                        return ['allergens' => array_values(array_unique(array_map(
                            fn ($tag) => strtolower((string) preg_replace('/^[a-z]{2}:/', '', (string) $tag)),
                            $tags,
                        ))), 'status' => 'found'];
                    }

                    // Throttled or unavailable: back off and retry, else degrade.
                    if (\in_array($code, [429, 503], true) && $attempt < $this->maxAttempts) {
                        $this->backOff($response, $attempt);
                        continue;
                    }
                    $item->expiresAfter($this->ttlError);

                    return ['allergens' => [], 'status' => 'error'];
                } catch (TransportExceptionInterface $e) {
                    if ($attempt < $this->maxAttempts) {
                        $this->sleepSeconds($attempt * $this->retryBaseSeconds);
                        continue;
                    }
                    $item->expiresAfter($this->ttlError);

                    return ['allergens' => [], 'status' => 'error'];
                } catch (\Throwable) {
                    $item->expiresAfter($this->ttlError);

                    return ['allergens' => [], 'status' => 'error'];
                }
            }
        });
    }

    private function backOff(ResponseInterface $response, int $attempt): void
    {
        $retryAfter = (int) ($response->getHeaders(false)['retry-after'][0] ?? 0);
        $wait = $retryAfter > 0 ? min($retryAfter, 10) : $attempt * $this->retryBaseSeconds;
        $this->sleepSeconds($wait);
    }

    private function sleepSeconds(int $seconds): void
    {
        if ($seconds > 0) {
            sleep($seconds);
        }
    }
}
