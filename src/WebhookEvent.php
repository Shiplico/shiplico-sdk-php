<?php

namespace Shiplico;

/**
 * A message that Shiplico sent to your server.
 */
final class WebhookEvent
{
    public const LABEL_CREATED = 'label.created';
    public const LABEL_REFUSED = 'label.refused';
    public const LABEL_CANCELLED = 'label.cancelled';
    public const RETURN_CREATED = 'return.created';
    public const BATCH_COMPLETED = 'batch.completed';
    public const DELIVERY_MODES_UPDATED = 'delivery_modes.updated';
    public const PING = 'ping';

    /**
     * @param string               $id   stays the same when Shiplico sends the message again
     * @param array<string, mixed> $data
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly \DateTimeImmutable $timestamp,
        public readonly array $data,
    ) {
    }
}
