<?php

namespace Shiplico\Service;

use Shiplico\ApiClient;
use Shiplico\PickupPoint;

final class PickupPointService
{
    /**
     * @internal
     */
    public function __construct(
        private readonly ApiClient $api,
    ) {
    }

    /**
     * Finds the open points near an address, with the contract of the merchant.
     *
     * A delivery rule must link the delivery mode to a service with a pickup point. The weight is in grams.
     *
     * @param array{deliveryMode: string, country: string, postalCode: string, city?: string, weight?: int} $search
     *
     * @return list<PickupPoint>
     */
    public function list(array $search): array
    {
        return $this->api->page('/pickup-points', $search, PickupPoint::fromArray(...))->items;
    }
}
