<?php

namespace Shiplico;

final class PickupPoint
{
    public function __construct(
        /** Send it in the "pickupPoint" of the order. */
        public readonly string $id,
        /** Send it in the "pickupNetwork" of the order. */
        public readonly string $network,
        public readonly string $name,
        public readonly string $address,
        public readonly string $postalCode,
        public readonly string $city,
        /** Some carriers do not give the position. */
        public readonly ?float $latitude,
        public readonly ?float $longitude,
    ) {
    }

    /**
     * @internal
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['id'], $data['network'], $data['name'], $data['address'], $data['postalCode'], $data['city'], $data['latitude'] ?? null, $data['longitude'] ?? null);
    }
}
