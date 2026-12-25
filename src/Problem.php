<?php

namespace Shiplico;

/**
 * What stops an order. The code never changes. The texts follow the locale of the client.
 */
final class Problem
{
    public function __construct(
        public readonly string $code,
        public readonly string $field,
        public readonly string $expected,
        public readonly string $action,
        public readonly bool $blocking,
    ) {
    }

    /**
     * @internal
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data['code'], $data['field'], $data['expected'], $data['action'], $data['blocking']);
    }
}
