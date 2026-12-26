# Shiplico PHP SDK

[![CI](https://github.com/Shiplico/shiplico-sdk-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Shiplico/shiplico-sdk-php/actions/workflows/ci.yml)
[![License](https://img.shields.io/github/license/Shiplico/shiplico-sdk-php)](LICENSE)

The Shiplico PHP library calls the API of Shiplico from an application written in PHP. It covers the two parts of a delivery:

- **At the checkout**: it lists the carriers of the shop, with the delay and the price for each buyer.
- **After the payment**: it sends the orders, then reads their problems, their parcels and their tracking numbers.

It also finds the pickup points and checks the signature of the webhooks.

The API cannot create a label: a person confirms each batch in Shiplico.

## Requirements

- PHP 8.1 or later, with the `json` extension.
- A [PSR-18](https://www.php-fig.org/psr/psr-18/) HTTP client, such as Guzzle or Symfony HttpClient. Most frameworks have one.
- A Shiplico plan that includes the API: Pro, Business or Scale.

## Installation

Install the library with [Composer](https://getcomposer.org/):

```bash
composer require shiplico/shiplico-sdk-php
```

If your project has no HTTP client, add one:

```bash
composer require symfony/http-client nyholm/psr7
```

## Getting started

Create a key under **API keys** in Shiplico.

```php
$shiplico = new Shiplico\ShiplicoClient(getenv('SHIPLICO_KEY'));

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

foreach ($order->problems as $problem) {
    echo $problem->field, ': ', $problem->action, PHP_EOL;
}
```

Keep the key on your server. It opens the whole shop, so it must never be in a web page or in a mobile application.

The [examples](examples) folder has complete files.

## Checkout

The merchant chooses the delivery modes, their countries and their prices under **Delivery modes** in Shiplico. Your checkout shows the ones that go to the buyer. The weight is in grams, and the amounts are in cents.

```php
foreach ($shiplico->deliveryModes->list() as $mode) {
    $price = $mode->priceFor(country: 'CH', weight: 800, goods: 4500, postalCode: '8001');
    if (null !== $price) {
        // "Express delivery", "DHL Express", "1 to 2 working days", 2990
        echo $mode->name, $mode->carrierName, $mode->description, $price;
    }
}
```

`priceFor()` gives `null` when the mode does not go to the country, or when the cart is too heavy. The price is 0 when the goods reach the amount of the free delivery. The postal code tells the French overseas territories apart, because each one has its own prices. Show only the modes in the currency of the cart.

Keep a copy of the list, so the checkout does not wait for the API. `json_encode()` writes a mode, and `DeliveryMode::fromArray()` reads it. The [webhook](#webhooks) `delivery_modes.updated` tells you when to read it again. When the buyer pays, send the `name` of the mode in the field `deliveryMode` of the order: Shiplico then knows the carrier and the service of the label.

The price does not include the customs duties of the destination country.

## Orders

`send()` creates the order, or updates it if it exists. The first argument is the identifier of the order in your shop, without a slash. You can send the same order twice: the second call changes nothing.

```php
$order = $shiplico->orders->retrieve('1001');

foreach ($shiplico->orders->list(['status' => Shiplico\Order::STATUS_BLOCKED]) as $order) {
    echo $order->reference, PHP_EOL;
}
```

An order that is in a batch, has a label or is excluded cannot change: `send()` throws a `ConflictException`.

### Pickup points

When the buyer chose a service with a pickup point, find the points near their address. The weight is in grams.

```php
$points = $shiplico->pickupPoints->list([
    'deliveryMode' => 'Pickup point',
    'country' => 'FR',
    'postalCode' => '76600',
    'weight' => 1600,
]);

$shiplico->orders->send('1001', [
    ...$order,
    'pickupPoint' => $points[0]->id,
    'pickupNetwork' => $points[0]->network,
]);
```

The delivery mode is the one of your shop. A delivery rule in Shiplico must link it to a service with a pickup point. Some carriers do not give the position of the points.

### Customs

A parcel that leaves the European Union needs a customs declaration. Send the articles of the order, and Shiplico makes the declaration. The prices are in cents, without the taxes. The weight is the one of one unit, in grams.

```php
$shiplico->orders->send('1002', [
    'reference' => 'CMD-1002',
    'recipient' => ['country' => 'CH', /* ... */],
    'currency' => 'EUR',
    'shippingPrice' => 1290,
    'articles' => [
        ['name' => 'Soap', 'quantity' => 2, 'unitPrice' => 650, 'reference' => 'SOAP', 'weight' => 100, 'hsCode' => '340111', 'origin' => 'FR'],
    ],
]);
```

`hsCode` and `origin` are optional. When they are missing, the merchant fills them in once for each `reference`. Shiplico does not keep the articles of the other orders.

## Parcels

```php
$parcels = $shiplico->parcels->list([
    'status' => Shiplico\Parcel::STATUS_LABELLED,
    'labelledAt' => ['after' => '2027-01-01'],
]);

foreach ($parcels as $parcel) {
    echo $parcel->order, ' ', $parcel->trackingNumber, PHP_EOL;
}
```

When `$parcel->simulated` is `true`, the label is a specimen: do not send its number to the buyer.

## Lists

A `foreach` goes through all the pages and asks for them one by one. To read one page only, use its items:

```php
$page = $shiplico->orders->list(['page' => 2, 'itemsPerPage' => 100]);

echo $page->totalItems;
foreach ($page->items as $order) {
    // ...
}
```

## Webhooks

Add an address under **Webhooks** in Shiplico, or with the API. The secret is given only once:

```php
$endpoint = $shiplico->webhookEndpoints->create([
    'url' => 'https://www.my-shop.com/shiplico',
    'events' => [Shiplico\WebhookEvent::LABEL_CREATED],
]);
save($endpoint->secret);
```

On the page that receives the messages, check the signature before you trust the content:

```php
try {
    $event = Shiplico\Webhook::constructEvent(file_get_contents('php://input'), getallheaders(), $secret);
} catch (Shiplico\Exception\SignatureVerificationException) {
    http_response_code(401);
    exit;
}

if (Shiplico\WebhookEvent::LABEL_CREATED === $event->type) {
    echo $event->data['trackingNumber'];
}
```

The same message can arrive twice. Its `$event->id` stays the same, so save it and ignore the second one.

## Errors

Every exception implements `Shiplico\Exception\ExceptionInterface`.

| Exception | Cause |
| --- | --- |
| `InvalidRequestException` | A field is unknown, too long or badly written. `$violations` names the fields |
| `AuthenticationException` | The key is missing, unknown or revoked |
| `PermissionException` | The plan of the shop does not include the API |
| `NotFoundException` | The shop has no such order, parcel or address |
| `ConflictException` | The order cannot change any more, or the shop has too many webhook addresses |
| `RateLimitException` | The shop made more than 600 calls in one minute. `$retryAfter` gives the seconds to wait |
| `ApiErrorException` | Another error of the API. It is also the parent of the exceptions above |
| `ApiConnectionException` | The API did not answer |
| `SignatureVerificationException` | A webhook does not come from Shiplico, or it is too old |

## Configuration

```php
$shiplico = new Shiplico\ShiplicoClient(
    $key,
    locale: 'fr',
    maxRetries: 3,
    httpClient: $myPsr18Client,
);
```

- `locale` is the language of the problems: `en` or `fr`.
- `maxRetries` is the number of new attempts after a network failure, an error of the server or a 429 answer that asks for 10 seconds at most. The default is 2. The creation of a webhook address is not sent again after a failure, because it could make a duplicate.
- `httpClient` is your own PSR-18 client. Use it to set a timeout or a proxy.

## Documentation

The documentation of Shiplico describes each field of the API and each event of the webhooks, on the pages **API** and **Webhooks**.

## Development

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
```

To run the examples, put your key in `SHIPLICO_KEY`.

### Release

The commits follow [Conventional Commits](https://www.conventionalcommits.org/). To publish a version, merge `main` into `stable`:

```bash
git switch stable
git merge main
git push
```

GitHub runs the tests, then chooses the number from the commits: `fix` changes `0.0.1`, `feat` changes `0.1.0`, and `feat!` changes `1.0.0`. It writes the changelog and creates the release. Packagist reads the new version from its tag.

## License

The library is available under the [MIT License](LICENSE).
