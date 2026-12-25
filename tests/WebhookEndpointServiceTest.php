<?php

namespace Shiplico\Tests;

use Shiplico\WebhookEvent;

final class WebhookEndpointServiceTest extends ClientTestCase
{
    private const ENDPOINT = ['id' => '01a2ae44', 'url' => 'https://shop.example.com/hook', 'events' => ['label.created'], 'paused' => false];

    public function testItManagesTheAddresses(): void
    {
        $endpoints = $this->client(
            self::answer(self::ENDPOINT + ['secret' => 'whsec_c2VjcmV0'], 201),
            self::answer(['totalItems' => 1, 'member' => [self::ENDPOINT]]),
            self::answer(self::ENDPOINT),
            self::answer(self::ENDPOINT),
            self::answer(null, 204),
        )->webhookEndpoints;
        $data = ['url' => 'https://shop.example.com/hook', 'events' => [WebhookEvent::LABEL_CREATED]];

        self::assertSame('whsec_c2VjcmV0', $endpoints->create($data)->secret);
        self::assertNull($endpoints->list()[0]->secret);
        self::assertSame('01a2ae44', $endpoints->retrieve('01a2ae44')->id);
        self::assertFalse($endpoints->update('01a2ae44', $data)->paused);
        $endpoints->delete('01a2ae44');

        self::assertSame(
            ['POST /webhook-endpoints', 'GET /webhook-endpoints', 'GET /webhook-endpoints/01a2ae44', 'PUT /webhook-endpoints/01a2ae44', 'DELETE /webhook-endpoints/01a2ae44'],
            array_map(static fn ($request) => $request->getMethod().' '.$request->getUri()->getPath(), $this->http->requests),
        );
    }
}
