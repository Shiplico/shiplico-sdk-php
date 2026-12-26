<?php

namespace Shiplico;

use Psr\Http\Client\ClientInterface;
use Shiplico\Service\DeliveryModeService;
use Shiplico\Service\OrderService;
use Shiplico\Service\ParcelService;
use Shiplico\Service\PickupPointService;
use Shiplico\Service\WebhookEndpointService;

/**
 * Calls the API of Shiplico for one shop.
 */
final class ShiplicoClient
{
    public const VERSION = '0.1.0';
    public const API_URL = 'https://api.shiplico.example';

    public readonly DeliveryModeService $deliveryModes;
    public readonly OrderService $orders;
    public readonly ParcelService $parcels;
    public readonly PickupPointService $pickupPoints;
    public readonly WebhookEndpointService $webhookEndpoints;

    /**
     * @param string                       $apiKey     the key of the shop. Keep it on your server
     * @param string|null                  $locale     the language of the problems: "en" or "fr"
     * @param int                          $maxRetries the number of new attempts after a failure
     * @param ClientInterface|null         $httpClient a PSR-18 client, to set a proxy or a timeout
     * @param string                       $baseUrl    another address of the API, for your tests
     * @param (\Closure(float): void)|null $sleep      waits between two attempts
     */
    public function __construct(
        #[\SensitiveParameter]
        string $apiKey,
        ?string $locale = null,
        int $maxRetries = 2,
        ?ClientInterface $httpClient = null,
        string $baseUrl = self::API_URL,
        ?\Closure $sleep = null,
    ) {
        $api = new ApiClient($apiKey, $baseUrl, $locale, $maxRetries, $httpClient, $sleep ?? static function (float $seconds): void { usleep((int) ($seconds * 1_000_000)); });

        $this->deliveryModes = new DeliveryModeService($api);
        $this->orders = new OrderService($api);
        $this->parcels = new ParcelService($api);
        $this->pickupPoints = new PickupPointService($api);
        $this->webhookEndpoints = new WebhookEndpointService($api);
    }
}
