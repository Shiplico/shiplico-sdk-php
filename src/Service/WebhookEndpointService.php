<?php

namespace Shiplico\Service;

use Shiplico\ApiClient;
use Shiplico\WebhookEndpoint;

/**
 * @phpstan-type WebhookEndpointData array{url: string, events: list<string>}
 */
final class WebhookEndpointService
{
    /**
     * @internal
     */
    public function __construct(
        private readonly ApiClient $api,
    ) {
    }

    /**
     * The answer holds the secret. The API does not give it again.
     *
     * @param WebhookEndpointData $endpoint
     */
    public function create(array $endpoint): WebhookEndpoint
    {
        return WebhookEndpoint::fromArray($this->api->request('POST', '/webhook-endpoints', $endpoint));
    }

    public function retrieve(string $id): WebhookEndpoint
    {
        return WebhookEndpoint::fromArray($this->api->request('GET', '/webhook-endpoints/'.rawurlencode($id)));
    }

    /**
     * Replaces the address and its events. A paused address starts again.
     *
     * @param WebhookEndpointData $endpoint
     */
    public function update(string $id, array $endpoint): WebhookEndpoint
    {
        return WebhookEndpoint::fromArray($this->api->request('PUT', '/webhook-endpoints/'.rawurlencode($id), $endpoint));
    }

    public function delete(string $id): void
    {
        $this->api->request('DELETE', '/webhook-endpoints/'.rawurlencode($id));
    }

    /**
     * @return list<WebhookEndpoint>
     */
    public function list(): array
    {
        return $this->api->page('/webhook-endpoints', [], WebhookEndpoint::fromArray(...))->items;
    }
}
