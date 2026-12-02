<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\OpenFoodFactsClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenFoodFactsClientTest extends TestCase
{
    public function testFoundProductReturnsNormalizedTags(): void
    {
        $seenUrl = null;
        $http = new MockHttpClient(function (string $method, string $url) use (&$seenUrl): MockResponse {
            $seenUrl = $url;

            return new MockResponse(json_encode([
                'status' => 1,
                'product' => ['allergens_tags' => ['en:milk', 'en:nuts', 'en:soybeans']],
            ]));
        });
        $client = new OpenFoodFactsClient($http, new ArrayAdapter());

        $result = $client->fetchByBarcode('3017620422003');

        self::assertSame('found', $result['status']);
        self::assertSame(['milk', 'nuts', 'soybeans'], $result['allergens']);
        self::assertSame(1, $http->getRequestsCount());
        self::assertStringContainsString('3017620422003', (string) $seenUrl);
    }

    public function testUnknownProductIsMissing(): void
    {
        $http = new MockHttpClient(new MockResponse(json_encode(['status' => 0])));
        $client = new OpenFoodFactsClient($http, new ArrayAdapter());

        $result = $client->fetchByBarcode('6111250000000');

        self::assertSame('missing', $result['status']);
        self::assertSame([], $result['allergens']);
    }

    public function testNotFoundStatusIsMissing(): void
    {
        $http = new MockHttpClient(new MockResponse(
            json_encode(['status' => 0, 'status_verbose' => 'product not found']),
            ['http_code' => 404],
        ));
        $client = new OpenFoodFactsClient($http, new ArrayAdapter());

        $result = $client->fetchByBarcode('6111251000009');

        self::assertSame('missing', $result['status']);
        self::assertSame([], $result['allergens']);
    }

    public function testProductWithoutAllergenDataIsMissing(): void
    {
        $http = new MockHttpClient(new MockResponse(json_encode([
            'status' => 1, 'product' => ['product_name' => 'Eau'],
        ])));
        $client = new OpenFoodFactsClient($http, new ArrayAdapter());

        self::assertSame('missing', $client->fetchByBarcode('123')['status']);
    }

    public function testServerErrorDegradesToError(): void
    {
        $http = new MockHttpClient(new MockResponse('boom', ['http_code' => 500]));
        $client = new OpenFoodFactsClient($http, new ArrayAdapter());

        $result = $client->fetchByBarcode('3017620422003');

        self::assertSame('error', $result['status']);
        self::assertSame([], $result['allergens']);
    }

    public function testTransportFailureDegradesToError(): void
    {
        $calls = 0;
        $http = new MockHttpClient(function () use (&$calls): never {
            ++$calls;
            throw new TransportException('DNS down');
        });
        $client = new OpenFoodFactsClient($http, new ArrayAdapter(), 5, 604800, 86400, 300, 3, 0);

        self::assertSame('error', $client->fetchByBarcode('3017620422003')['status']);
        self::assertSame(3, $calls, 'transport failures are retried');
    }

    public function testThrottleIsRetriedUntilSuccess(): void
    {
        $http = new MockHttpClient([
            new MockResponse('', ['http_code' => 429]),
            new MockResponse('', ['http_code' => 429]),
            new MockResponse(json_encode([
                'status' => 1, 'product' => ['allergens_tags' => ['en:milk']],
            ])),
        ]);
        $client = new OpenFoodFactsClient($http, new ArrayAdapter(), 5, 604800, 86400, 300, 3, 0);

        $result = $client->fetchByBarcode('3017620422003');

        self::assertSame('found', $result['status']);
        self::assertSame(['milk'], $result['allergens']);
        self::assertSame(3, $http->getRequestsCount());
    }

    public function testPersistentThrottleDegradesToError(): void
    {
        $http = new MockHttpClient([
            new MockResponse('', ['http_code' => 429]),
            new MockResponse('', ['http_code' => 429]),
            new MockResponse('', ['http_code' => 429]),
            new MockResponse(json_encode(['status' => 1, 'product' => ['allergens_tags' => ['en:milk']]])),
        ]);
        $client = new OpenFoodFactsClient($http, new ArrayAdapter(), 5, 604800, 86400, 300, 3, 0);

        self::assertSame('error', $client->fetchByBarcode('3017620422003')['status']);
        self::assertSame(3, $http->getRequestsCount(), 'gives up after max attempts');
    }

    public function testResponsesAreCached(): void
    {
        $http = new MockHttpClient(new MockResponse(json_encode([
            'status' => 1, 'product' => ['allergens_tags' => ['en:milk']],
        ])));
        $client = new OpenFoodFactsClient($http, new ArrayAdapter());

        $client->fetchByBarcode('3017620422003');
        $result = $client->fetchByBarcode('3017620422003');

        self::assertSame('found', $result['status']);
        self::assertSame(1, $http->getRequestsCount(), 'second call served from cache');
    }
}
