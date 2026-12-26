<?php

namespace Shiplico\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Shiplico\DeliveryMode;

final class DeliveryModeServiceTest extends ClientTestCase
{
    private const MODE = [
        'id' => '01a2b37d-e983-759f-9665-cf30719afbec',
        'name' => 'Express delivery',
        'description' => '1 working day',
        'carrier' => 'ups',
        'carrierName' => 'UPS',
        'service' => 'ups_standard',
        'currency' => 'EUR',
        'freeFrom' => 6000,
        'prices' => [
            ['country' => 'FR', 'maxWeight' => 30000, 'amount' => 1990],
            ['country' => 'FR', 'maxWeight' => 1000, 'amount' => 990],
            ['country' => 'RE', 'maxWeight' => 1000, 'amount' => 2490],
        ],
    ];

    public function testItListsTheDeliveryModes(): void
    {
        $simple = array_diff_key(self::MODE, ['description' => true, 'freeFrom' => true]);
        $modes = $this->client(self::answer(['totalItems' => 2, 'member' => [['@type' => 'DeliveryMode'] + self::MODE, $simple]]))->deliveryModes->list();

        self::assertCount(2, $modes);
        self::assertSame(['Express delivery', 'UPS', 6000], [$modes[0]->name, $modes[0]->carrierName, $modes[0]->freeFrom]);
        self::assertSame([null, null], [$modes[1]->description, $modes[1]->freeFrom]);
        self::assertSame('https://api.example.com/delivery-modes', (string) $this->http->requests[0]->getUri());
    }

    public function testAModeCanBeSavedAsJson(): void
    {
        $mode = DeliveryMode::fromArray(self::MODE);

        self::assertEquals($mode, DeliveryMode::fromArray(json_decode(json_encode($mode, \JSON_THROW_ON_ERROR), true)));
    }

    /**
     * @param array{country: string, weight: float, goods?: int, postalCode?: string} $cart
     */
    #[DataProvider('carts')]
    public function testItGivesThePriceOfACart(array $cart, ?int $price): void
    {
        self::assertSame($price, DeliveryMode::fromArray(self::MODE)->priceFor(...$cart));
    }

    /**
     * @return iterable<string, array{array<string, string|int|float>, int|null}>
     */
    public static function carts(): iterable
    {
        yield 'light' => [['country' => 'FR', 'weight' => 1000, 'goods' => 5999], 990];
        yield 'heavy' => [['country' => 'fr', 'weight' => 1000.5], 1990];
        yield 'too heavy' => [['country' => 'FR', 'weight' => 30001], null];
        yield 'another country' => [['country' => 'CH', 'weight' => 100, 'goods' => 9000], null];
        yield 'expensive' => [['country' => 'FR', 'weight' => 100, 'goods' => 6000], 0];
        yield 'an overseas postal code' => [['country' => 'FR', 'weight' => 100, 'postalCode' => '97400'], 2490];
        yield 'a territory without a price' => [['country' => 'FR', 'weight' => 100, 'postalCode' => '97133'], null];
    }
}
