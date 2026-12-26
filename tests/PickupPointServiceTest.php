<?php

namespace Shiplico\Tests;

final class PickupPointServiceTest extends ClientTestCase
{
    public function testItFindsThePickupPoints(): void
    {
        $point = ['id' => '012345', 'network' => 'mondial_relay', 'name' => 'Tabac du Port', 'address' => '3 Quai', 'postalCode' => '76600', 'city' => 'Le Havre', 'latitude' => 49.4938];
        $points = $this->client(self::answer(['totalItems' => 1, 'member' => [$point]]))->pickupPoints->list(['deliveryMode' => 'Pickup point', 'country' => 'FR', 'postalCode' => '76600', 'weight' => 1600]);

        self::assertCount(1, $points);
        self::assertSame(['012345', 'mondial_relay', 49.4938, null], [$points[0]->id, $points[0]->network, $points[0]->latitude, $points[0]->longitude]);
        self::assertSame('https://api.example.com/pickup-points?deliveryMode=Pickup%20point&country=FR&postalCode=76600&weight=1600', (string) $this->http->requests[0]->getUri());
    }
}
