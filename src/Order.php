<?php

namespace Shiplico;

/**
 * An order of the shop. The API never returns the address of the buyer.
 */
final class Order
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_READY = 'ready';
    public const STATUS_BLOCKED = 'blocked';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_LABELLED = 'labelled';
    public const STATUS_EXCLUDED = 'excluded';

    /**
     * @param string        $id       the identifier of the order in the shop
     * @param list<Problem> $problems
     * @param list<string>  $parcels  the references of the parcels
     */
    public function __construct(
        public readonly string $id,
        public readonly string $reference,
        public readonly string $status,
        public readonly array $problems,
        public readonly array $parcels,
        public readonly \DateTimeImmutable $placedAt,
        public readonly \DateTimeImmutable $importedAt,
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
            $data['id'],
            $data['reference'],
            $data['status'],
            array_values(array_map(Problem::fromArray(...), $data['problems'])),
            array_values(array_map(ApiClient::identifier(...), $data['parcels'])),
            new \DateTimeImmutable($data['placedAt']),
            new \DateTimeImmutable($data['importedAt']),
        );
    }
}
