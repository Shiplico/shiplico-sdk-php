<?php

namespace Shiplico\Tests;

final class ParcelServiceTest extends ClientTestCase
{
    private const PARCEL = [
        'reference' => 'K7M2PQ9XWA', 'order' => '/orders/shop%201001', 'status' => 'labelled', 'carrier' => 'ups', 'carrierName' => 'UPS', 'service' => 'ups_standard',
        'weight' => 1600, 'trackingNumber' => '1Z999AA10123456784', 'isReturn' => false, 'simulated' => true, 'labelledAt' => '2027-01-15T10:30:00+01:00',
    ];

    public function testItRetrievesAParcel(): void
    {
        $parcel = $this->client(self::answer(self::PARCEL))->parcels->retrieve('K7M2PQ9XWA');

        self::assertSame('https://api.example.com/parcels/K7M2PQ9XWA', (string) $this->http->requests[0]->getUri());
        self::assertSame('shop 1001', $parcel->order);
        self::assertSame('UPS', $parcel->carrierName);
        self::assertSame('1Z999AA10123456784', $parcel->trackingNumber);
        self::assertNull($parcel->trackingPage);
        self::assertTrue($parcel->simulated);
    }

    public function testItFiltersTheParcels(): void
    {
        $page = $this->client(self::answer(['totalItems' => 1, 'member' => [self::PARCEL]]))->parcels->list(['status' => 'labelled', 'labelledAt' => ['after' => '2027-01-01']]);

        self::assertCount(1, iterator_to_array($page));
        self::assertSame('status=labelled&labelledAt[after]=2027-01-01', rawurldecode($this->http->requests[0]->getUri()->getQuery()));
    }
}
