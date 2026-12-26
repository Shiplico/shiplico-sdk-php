<?php

namespace Shiplico;

/**
 * A parcel and its tracking number.
 */
final class Parcel
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_REQUESTED = 'requested';
    public const STATUS_LABELLED = 'labelled';
    public const STATUS_REFUSED = 'refused';
    public const STATUS_UNCERTAIN = 'uncertain';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @param string      $order        the identifier of the order in the shop
     * @param string      $carrierName  the name to show to the buyer
     * @param int         $weight       in grams
     * @param string|null $trackingUrl  the page of the carrier
     * @param string|null $trackingPage the page of the shop for the buyer, when the shop has one
     * @param bool        $isReturn     the buyer sends this parcel back to the shop
     * @param bool        $simulated    the label is a specimen: do not send its number to the buyer
     */
    public function __construct(
        public readonly string $reference,
        public readonly string $order,
        public readonly string $status,
        public readonly string $carrier,
        public readonly string $carrierName,
        public readonly string $service,
        public readonly int $weight,
        public readonly ?string $trackingNumber,
        public readonly ?string $trackingUrl,
        public readonly ?string $trackingPage,
        public readonly bool $isReturn,
        public readonly bool $simulated,
        public readonly ?\DateTimeImmutable $labelledAt,
    ) {
    }

    /**
     * @internal
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['reference'],
            ApiClient::identifier($data['order']),
            $data['status'],
            $data['carrier'],
            $data['carrierName'],
            $data['service'],
            $data['weight'],
            $data['trackingNumber'] ?? null,
            $data['trackingUrl'] ?? null,
            $data['trackingPage'] ?? null,
            $data['isReturn'],
            $data['simulated'],
            isset($data['labelledAt']) ? new \DateTimeImmutable($data['labelledAt']) : null,
        );
    }
}
