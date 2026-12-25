<?php

namespace Shiplico\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shiplico\Exception\SignatureVerificationException;
use Shiplico\Webhook;
use Shiplico\WebhookEvent;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';
    private const PAYLOAD = '{"type":"label.created","timestamp":"2026-12-25T09:30:00+00:00","data":{"order":{"id":"1001"}}}';

    public function testItReadsASignedMessage(): void
    {
        $event = Webhook::constructEvent(self::PAYLOAD, self::headers(), self::SECRET);

        self::assertSame('msg_1', $event->id);
        self::assertSame(WebhookEvent::LABEL_CREATED, $event->type);
        self::assertSame('1001', $event->data['order']['id']);
        self::assertSame('2026-12-25', $event->timestamp->format('Y-m-d'));
    }

    public function testItReadsTheExampleOfTheSpecification(): void
    {
        $this->expectExceptionMessage('The message is too old.');

        Webhook::constructEvent('{"test": 2432232314}', ['webhook-id' => 'msg_p5jXN8AQM9LWM0D4loKWxJek', 'webhook-timestamp' => '1614265330', 'webhook-signature' => 'v1,g0hM9SsE+OTPJTGt/tmIKtSyZlE3uFJELVlNIOLJ1OE='], self::SECRET);
    }

    public function testOneValidSignatureIsEnough(): void
    {
        $headers = self::headers();
        $headers['webhook-signature'] = 'v1,b3RoZXI= '.$headers['webhook-signature'];

        self::assertSame('msg_1', Webhook::constructEvent(self::PAYLOAD, array_map(static fn (string $value) => [$value], $headers), self::SECRET)->id);
    }

    /**
     * @param array<string, string> $change
     */
    #[DataProvider('refusals')]
    public function testItRefusesTheRest(array $change, string $payload = self::PAYLOAD, string $secret = self::SECRET): void
    {
        $this->expectException(SignatureVerificationException::class);

        Webhook::constructEvent($payload, $change + self::headers(), $secret);
    }

    /**
     * @return iterable<string, array{0: array<string, string>, 1?: string, 2?: string}>
     */
    public static function refusals(): iterable
    {
        yield 'another body' => [[], '{"type":"label.refused"}'];
        yield 'another identifier' => [['webhook-id' => 'msg_2']];
        yield 'another secret' => [[], self::PAYLOAD, 'whsec_c2VjcmV0'];
        yield 'an empty secret' => [self::headers(''), self::PAYLOAD, ''];
        yield 'no signature' => [['webhook-signature' => '']];
        yield 'an old message' => [self::headers(time: time() - 301)];
        yield 'a message of the future' => [self::headers(time: time() + 310)];
    }

    /**
     * @return array<string, string>
     */
    private static function headers(string $secret = self::SECRET, ?int $time = null): array
    {
        $time ??= time();
        $key = (string) base64_decode(substr($secret, 6));

        return ['webhook-id' => 'msg_1', 'webhook-timestamp' => (string) $time, 'webhook-signature' => 'v1,'.base64_encode(hash_hmac('sha256', "msg_1.$time.".self::PAYLOAD, $key, true))];
    }
}
