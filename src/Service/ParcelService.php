<?php

namespace Shiplico\Service;

use Shiplico\ApiClient;
use Shiplico\Page;
use Shiplico\Parcel;

final class ParcelService
{
    /**
     * @internal
     */
    public function __construct(
        private readonly ApiClient $api,
    ) {
    }

    public function retrieve(string $reference): Parcel
    {
        return Parcel::fromArray($this->api->request('GET', '/parcels/'.rawurlencode($reference)));
    }

    /**
     * @param array{status?: string, trackingNumber?: string, labelledAt?: array{after?: string, before?: string}, page?: int, itemsPerPage?: int} $filters
     *
     * @return Page<Parcel>
     */
    public function list(array $filters = []): Page
    {
        return $this->api->page('/parcels', $filters, Parcel::fromArray(...));
    }
}
