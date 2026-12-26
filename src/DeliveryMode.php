<?php

namespace Shiplico;

/**
 * A way to deliver that the merchant offers at the checkout.
 */
final class DeliveryMode
{
    private const TERRITORIES = ['97133' => 'BL', '97150' => 'MF', '971' => 'GP', '972' => 'MQ', '973' => 'GF', '974' => 'RE', '975' => 'PM', '976' => 'YT', '986' => 'WF', '987' => 'PF', '988' => 'NC'];

    /**
     * @param list<array{country: string, maxWeight: int, amount: int}> $prices what the buyer pays, in cents, up to a weight in grams
     */
    public function __construct(
        public readonly string $id,
        /** Send it in the "deliveryMode" of the order. */
        public readonly string $name,
        /** The delay, or another text for the buyer. */
        public readonly ?string $description,
        public readonly string $carrier,
        /** The name of the carrier to show to the buyer. */
        public readonly string $carrierName,
        public readonly string $service,
        public readonly string $currency,
        /** The delivery is free from this amount of goods, in cents. */
        public readonly ?int $freeFrom,
        public readonly array $prices,
    ) {
    }

    /**
     * Gives what the buyer pays, in cents.
     *
     * @param string      $country    two letters, such as "FR"
     * @param float       $weight     in grams
     * @param int|null    $goods      the amount of the goods, in cents. Without it, the delivery is never free
     * @param string|null $postalCode tells the French overseas territories apart when the country is France
     *
     * @return int|null nothing when the mode does not go to this country, or when the cart is too heavy
     */
    public function priceFor(string $country, float $weight, ?int $goods = null, ?string $postalCode = null): ?int
    {
        $country = self::territory(strtoupper($country), (string) $postalCode);
        $price = null;
        foreach ($this->prices as $row) {
            if ($country === $row['country'] && $weight <= $row['maxWeight'] && (null === $price || $row['maxWeight'] < $price['maxWeight'])) {
                $price = $row;
            }
        }
        if (null === $price) {
            return null;
        }

        return null !== $this->freeFrom && null !== $goods && $goods >= $this->freeFrom ? 0 : $price['amount'];
    }

    /**
     * Reads a mode of the API, or the copy that you made with json_encode().
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $prices = array_map(static fn (array $row) => ['country' => $row['country'], 'maxWeight' => $row['maxWeight'], 'amount' => $row['amount']], $data['prices']);

        return new self($data['id'], $data['name'], $data['description'] ?? null, $data['carrier'], $data['carrierName'], $data['service'], $data['currency'], $data['freeFrom'] ?? null, array_values($prices));
    }

    /** A buyer can choose the country France for an overseas territory, which has its own prices. */
    private static function territory(string $country, string $postalCode): string
    {
        if ('FR' !== $country) {
            return $country;
        }
        $code = str_replace(' ', '', $postalCode);

        return self::TERRITORIES[$code] ?? self::TERRITORIES[substr($code, 0, 3)] ?? $country;
    }
}
