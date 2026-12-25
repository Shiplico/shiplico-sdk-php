<?php

/**
 * Shows the tracking numbers of the last seven days: php examples/list_tracking_numbers.php.
 */
require __DIR__.'/../vendor/autoload.php';

$shiplico = new Shiplico\ShiplicoClient((string) getenv('SHIPLICO_KEY'), (string) getenv('SHIPLICO_API'));

$parcels = $shiplico->parcels->list([
    'status' => Shiplico\Parcel::STATUS_LABELLED,
    'labelledAt' => ['after' => date('Y-m-d', strtotime('-7 days'))],
    'itemsPerPage' => 2,
]);

foreach ($parcels as $parcel) {
    echo $parcel->order, ' ', $parcel->carrier, ' ', $parcel->trackingNumber, $parcel->simulated ? ' (specimen)' : '', \PHP_EOL;
}
