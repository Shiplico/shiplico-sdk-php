<?php

/**
 * Sends an order, then shows what to correct: php examples/send_order.php.
 */
require __DIR__.'/../vendor/autoload.php';

$shiplico = new Shiplico\ShiplicoClient((string) getenv('SHIPLICO_KEY'), (string) getenv('SHIPLICO_API'));

$order = $shiplico->orders->send('1001', [
    'reference' => 'CMD-1001',
    'deliveryMode' => 'Express',
    'weight' => '1.6',
    'weightUnit' => 'kg',
    'recipient' => [
        'name' => 'Alix Exemple',
        'line1' => '1 rue des Essais',
        'postalCode' => '76600',
        'city' => 'Le Havre',
        'country' => 'FR',
        'email' => 'client@example.com',
    ],
]);

echo $order->reference, ': ', $order->status, \PHP_EOL;
foreach ($order->problems as $problem) {
    echo '- ', $problem->field, ': ', $problem->action, \PHP_EOL;
}
