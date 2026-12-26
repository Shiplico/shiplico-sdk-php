<?php

namespace Shiplico\Tests;

use Shiplico\Order;

final class OrderServiceTest extends ClientTestCase
{
    public function testItSendsAnOrder(): void
    {
        $order = $this->client(self::answer(self::ORDER, 201))->orders->send('shop/1001', ['reference' => 'CMD-1001', 'recipient' => ['city' => 'Orléans'], 'articles' => [['name' => 'Soap', 'quantity' => 2, 'unitPrice' => 650]], 'currency' => 'EUR', 'shippingPrice' => 1290]);

        $request = $this->http->requests[0];
        self::assertSame('PUT', $request->getMethod());
        self::assertSame('https://api.example.com/orders/shop%2F1001', (string) $request->getUri());
        self::assertSame('Bearer shiplico_test', $request->getHeaderLine('Authorization'));
        self::assertSame('application/ld+json', $request->getHeaderLine('Content-Type'));
        self::assertSame('fr', $request->getHeaderLine('Accept-Language'));
        self::assertStringStartsWith('shiplico-sdk-php/', $request->getHeaderLine('User-Agent'));
        self::assertSame('{"reference":"CMD-1001","recipient":{"city":"Orléans"},"articles":[{"name":"Soap","quantity":2,"unitPrice":650}],"currency":"EUR","shippingPrice":1290}', (string) $request->getBody());

        self::assertSame(Order::STATUS_BLOCKED, $order->status);
        self::assertSame(['K7M2PQ9XWA'], $order->parcels);
        self::assertSame('phone_missing', $order->problems[0]->code);
        self::assertTrue($order->problems[0]->blocking);
    }

    public function testItRetrievesAnOrder(): void
    {
        $order = $this->client(self::answer(self::ORDER))->orders->retrieve('1001');

        self::assertSame('GET', $this->http->requests[0]->getMethod());
        self::assertFalse($this->http->requests[0]->hasHeader('Content-Type'));
        self::assertSame('2027-01-15', $order->placedAt->format('Y-m-d'));
    }

    public function testAListGoesThroughAllThePages(): void
    {
        $next = '/orders?status=blocked&itemsPerPage=1&page=2';
        $page = $this->client(
            self::answer(['totalItems' => 2, 'member' => [self::ORDER], 'view' => ['next' => $next]]),
            self::answer(['totalItems' => 2, 'member' => [['id' => '1002'] + self::ORDER], 'view' => ['@id' => $next]]),
        )->orders->list(['status' => 'blocked', 'itemsPerPage' => 1]);

        self::assertSame(2, $page->totalItems);
        self::assertCount(1, $page->items);
        self::assertSame(['1001', '1002'], array_map(static fn (Order $order) => $order->id, iterator_to_array($page, false)));
        self::assertSame('status=blocked&itemsPerPage=1', $this->http->requests[0]->getUri()->getQuery());
        self::assertSame('https://api.example.com'.$next, (string) $this->http->requests[1]->getUri());
    }
}
