<?php

namespace Shiplico\Service;

use Shiplico\ApiClient;
use Shiplico\DeliveryMode;

final class DeliveryModeService
{
    /**
     * @internal
     */
    public function __construct(
        private readonly ApiClient $api,
    ) {
    }

    /**
     * Gives the modes that the merchant offers at the checkout.
     *
     * Keep a copy of them, and read them again when the event "delivery_modes.updated" arrives.
     *
     * @return list<DeliveryMode>
     */
    public function list(): array
    {
        return $this->api->page('/delivery-modes', [], DeliveryMode::fromArray(...))->items;
    }
}
