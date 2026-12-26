<?php

namespace Shiplico\Service;

use Shiplico\ApiClient;
use Shiplico\Order;
use Shiplico\Page;

/**
 * @phpstan-type Recipient array{
 *     name?: string|null,
 *     company?: string|null,
 *     line1?: string|null,
 *     line2?: string|null,
 *     postalCode?: string|null,
 *     city?: string|null,
 *     state?: string|null,
 *     country?: string|null,
 *     phone?: string|null,
 *     email?: string|null,
 * }
 * The prices are in cents, without the taxes. The weight is the one of one unit, in grams.
 *
 * @phpstan-type Article array{
 *     name: string,
 *     quantity?: int,
 *     unitPrice?: int,
 *     reference?: string|null,
 *     weight?: int|null,
 *     hsCode?: string|null,
 *     origin?: string|null,
 * }
 * @phpstan-type OrderData array{
 *     reference: string,
 *     deliveryMode?: string,
 *     weight?: string|null,
 *     weightUnit?: 'kg'|'g'|'lb'|'oz'|null,
 *     pickupPoint?: string|null,
 *     pickupNetwork?: string|null,
 *     trackingNumber?: string|null,
 *     placedAt?: string|null,
 *     recipient?: Recipient,
 *     articles?: list<Article>,
 *     currency?: string|null,
 *     shippingPrice?: int|null,
 * }
 */
final class OrderService
{
    /**
     * @internal
     */
    public function __construct(
        private readonly ApiClient $api,
    ) {
    }

    /**
     * Creates the order, or updates it if it exists. Sending the same order twice changes nothing.
     *
     * @param string    $id    the identifier of the order in the shop
     * @param OrderData $order
     */
    public function send(string $id, array $order): Order
    {
        return Order::fromArray($this->api->request('PUT', '/orders/'.rawurlencode($id), $order));
    }

    public function retrieve(string $id): Order
    {
        return Order::fromArray($this->api->request('GET', '/orders/'.rawurlencode($id)));
    }

    /**
     * @param array{status?: string, reference?: string, page?: int, itemsPerPage?: int} $filters
     *
     * @return Page<Order>
     */
    public function list(array $filters = []): Page
    {
        return $this->api->page('/orders', $filters, Order::fromArray(...));
    }
}
