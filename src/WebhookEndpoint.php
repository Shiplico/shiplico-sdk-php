<?php

namespace Shiplico;

/**
 * An address of your server that receives the events of the shop.
 */
final class WebhookEndpoint
{
    /**
     * @param list<string> $events
     * @param bool         $paused Shiplico stops after several failed attempts
     * @param string|null  $secret checks the signature of the messages. Only the answer to the creation contains it
     */
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly array $events,
        public readonly bool $paused,
        public readonly ?\DateTimeImmutable $deliveredAt,
        public readonly ?\DateTimeImmutable $failedAt,
        public readonly ?string $secret,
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
            $data['url'],
            $data['events'],
            $data['paused'],
            isset($data['deliveredAt']) ? new \DateTimeImmutable($data['deliveredAt']) : null,
            isset($data['failedAt']) ? new \DateTimeImmutable($data['failedAt']) : null,
            $data['secret'] ?? null,
        );
    }
}
