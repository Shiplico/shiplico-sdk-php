<?php

/**
 * Shows what a buyer can choose at the checkout: php examples/checkout.php CH 800 4500.
 */
require __DIR__.'/../vendor/autoload.php';

[, $country, $weight, $goods] = $argv + [1 => 'FR', '800', '4500'];
$shiplico = new Shiplico\ShiplicoClient((string) getenv('SHIPLICO_KEY'));

foreach ($shiplico->deliveryModes->list() as $mode) {
    $price = $mode->priceFor($country, (float) $weight, (int) $goods);
    if (null !== $price) {
        echo $mode->name, ' ', $mode->carrierName, ' ', $mode->description, ' ', $price / 100, ' ', $mode->currency, \PHP_EOL;
    }
}
