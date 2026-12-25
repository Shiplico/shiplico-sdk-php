<?php

namespace Shiplico\Tests;

use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;
use Shiplico\ShiplicoClient;

abstract class ClientTestCase extends TestCase
{
    protected const ORDER = [
        '@id' => '/orders/1001',
        '@type' => 'Order',
        'id' => '1001',
        'reference' => 'CMD-1001',
        'status' => 'blocked',
        'problems' => [['@type' => 'Problem', 'code' => 'phone_missing', 'field' => 'Phone', 'expected' => 'A number that works', 'action' => 'Ask the buyer for the number.', 'blocking' => true]],
        'parcels' => ['/parcels/K7M2PQ9XWA'],
        'placedAt' => '2027-01-15T10:30:00+01:00',
        'importedAt' => '2027-01-15T10:31:00+01:00',
    ];

    protected FakeHttpClient $http;

    /** @var list<float> */
    protected array $delays = [];

    protected function client(Response|ClientExceptionInterface ...$answers): ShiplicoClient
    {
        $this->http = new FakeHttpClient(...$answers);

        return new ShiplicoClient('shiplico_test', 'fr', httpClient: $this->http, baseUrl: 'https://api.example.com/', sleep: function (float $seconds): void { $this->delays[] = $seconds; });
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string>     $headers
     */
    protected static function answer(?array $body, int $status = 200, array $headers = []): Response
    {
        return new Response($status, $headers + ['Content-Type' => 'application/ld+json'], null === $body ? '' : json_encode($body, \JSON_THROW_ON_ERROR));
    }
}
