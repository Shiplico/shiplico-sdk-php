<?php

namespace Shiplico\Tests;

use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Client\ClientExceptionInterface;
use Shiplico\Exception\ApiConnectionException;
use Shiplico\Exception\ApiErrorException;
use Shiplico\Exception\AuthenticationException;
use Shiplico\Exception\ConflictException;
use Shiplico\Exception\InvalidRequestException;
use Shiplico\Exception\NotFoundException;
use Shiplico\Exception\PermissionException;
use Shiplico\Exception\RateLimitException;

final class ErrorTest extends ClientTestCase
{
    /**
     * @param class-string<ApiErrorException> $class
     */
    #[DataProvider('statuses')]
    public function testEachStatusHasItsException(int $status, string $class): void
    {
        try {
            $this->client(self::answer(['detail' => 'Because.'], $status, ['Retry-After' => '60']))->orders->retrieve('1001');
        } catch (ApiErrorException $exception) {
            self::assertSame($class, $exception::class);
            self::assertSame('Because.', $exception->getMessage());
            self::assertSame($status, $exception->status);

            return;
        }
        self::fail('No exception.');
    }

    /**
     * @return iterable<array{int, class-string<ApiErrorException>}>
     */
    public static function statuses(): iterable
    {
        yield [400, InvalidRequestException::class];
        yield [401, AuthenticationException::class];
        yield [403, PermissionException::class];
        yield [404, NotFoundException::class];
        yield [409, ConflictException::class];
        yield [422, InvalidRequestException::class];
        yield [429, RateLimitException::class];
        yield [302, ApiErrorException::class];
    }

    public function testARefusedFieldIsNamed(): void
    {
        $client = $this->client(self::answer(['detail' => 'reference: This value should not be blank.', 'violations' => [['propertyPath' => 'reference', 'message' => 'This value should not be blank.', 'code' => 'c1']]], 422));

        try {
            $client->orders->send('1001', ['reference' => '']);
            self::fail('No exception.');
        } catch (InvalidRequestException $exception) {
            self::assertSame([['propertyPath' => 'reference', 'message' => 'This value should not be blank.']], $exception->violations);
        }
    }

    public function testAnErrorCanBeAText(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('The API answered with the status 401.');

        $this->client(new Response(401, [], 'Not privileged to request the resource.'))->orders->list();
    }

    public function testItTriesAgainAfterAFailure(): void
    {
        $order = $this->client($this->networkFailure(), self::answer(null, 503), self::answer(self::ORDER))->orders->send('1001', ['reference' => 'CMD-1001']);

        self::assertSame('1001', $order->id);
        self::assertSame([0.5, 1.0], $this->delays);
        // Each attempt sends the whole body.
        self::assertSame('{"reference":"CMD-1001"}', (string) $this->http->requests[2]->getBody());
    }

    public function testItStopsAfterTheLastAttempt(): void
    {
        $this->expectException(ApiConnectionException::class);

        $this->client($this->networkFailure(), $this->networkFailure(), $this->networkFailure())->orders->retrieve('1001');
    }

    public function testACreationIsNotSentTwice(): void
    {
        try {
            $this->client(self::answer(null, 500))->webhookEndpoints->create(['url' => 'https://shop.example.com/hook', 'events' => ['label.created']]);
            self::fail('No exception.');
        } catch (ApiErrorException $exception) {
            self::assertSame(500, $exception->status);
            self::assertCount(1, $this->http->requests);
        }
    }

    public function testItWaitsForTheTimeThatTheApiAsks(): void
    {
        $this->client(self::answer(null, 429, ['Retry-After' => '3']), self::answer(self::ORDER))->orders->retrieve('1001');

        self::assertSame([3.0], $this->delays);
    }

    public function testItDoesNotHoldAPageForALongTime(): void
    {
        try {
            $this->client(self::answer(null, 429, ['Retry-After' => '42']))->orders->retrieve('1001');
            self::fail('No exception.');
        } catch (RateLimitException $exception) {
            self::assertSame(42, $exception->retryAfter);
            self::assertSame([], $this->delays);
        }
    }

    private function networkFailure(): ClientExceptionInterface
    {
        return new class('Connection refused') extends \RuntimeException implements ClientExceptionInterface {};
    }
}
