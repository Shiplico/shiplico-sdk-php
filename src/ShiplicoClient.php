<?php

namespace Shiplico;

use Psr\Http\Client\ClientInterface;
use Shiplico\Service\OrderService;
use Shiplico\Service\ParcelService;
use Shiplico\Service\WebhookEndpointService;

/**
 * Calls the API of Shiplico for one shop.
 */
final class ShiplicoClient
{
    public const VERSION = '0.1.0';

    public readonly OrderService $orders;
    public readonly ParcelService $parcels;
    public readonly WebhookEndpointService $webhookEndpoints;

    /**
     * @param string                       $apiKey     the key of the shop. Keep it on your server
     * @param string                       $baseUrl    the address of Shiplico, with "api." in front of its name
     * @param string|null                  $locale     the language of the problems: "en" or "fr"
     * @param int                          $maxRetries the number of new attempts after a failure
     * @param ClientInterface|null         $httpClient a PSR-18 client, to set a proxy or a timeout
     * @param (\Closure(float): void)|null $sleep      waits between two attempts
     */
    public function __construct(
        #[\SensitiveParameter]
        string $apiKey,
        string $baseUrl,
        ?string $locale = null,
        int $maxRetries = 2,
        ?ClientInterface $httpClient = null,
        ?\Closure $sleep = null,
    ) {
        $api = new ApiClient($apiKey, $baseUrl, $locale, $maxRetries, $httpClient, $sleep ?? static function (float $seconds): void { usleep((int) ($seconds * 1_000_000)); });

        $this->orders = new OrderService($api);
        $this->parcels = new ParcelService($api);
        $this->webhookEndpoints = new WebhookEndpointService($api);
    }
}
