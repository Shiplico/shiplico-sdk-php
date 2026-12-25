<?php

namespace Shiplico;

use Shiplico\Exception\SignatureVerificationException;

/**
 * Checks and reads the messages of Shiplico.
 *
 * @see https://github.com/standard-webhooks/standard-webhooks/blob/main/spec/standard-webhooks.md
 */
final class Webhook
{
    public const DEFAULT_TOLERANCE = 300;

    /**
     * @param string                             $payload   the body exactly as you received it
     * @param array<string, string|list<string>> $headers   the headers of the request, in any case
     * @param string                             $secret    starts with "whsec_"
     * @param int                                $tolerance the age of the oldest message to accept, in seconds
     *
     * @throws SignatureVerificationException
     */
    public static function constructEvent(string $payload, array $headers, #[\SensitiveParameter] string $secret, int $tolerance = self::DEFAULT_TOLERANCE): WebhookEvent
    {
        $headers = array_map(static fn (string|array $value) => \is_array($value) ? (string) ($value[0] ?? '') : $value, array_change_key_case($headers));
        [$id, $timestamp, $signatures] = [$headers['webhook-id'] ?? '', $headers['webhook-timestamp'] ?? '', $headers['webhook-signature'] ?? ''];
        if ('' === $id || !ctype_digit($timestamp) || '' === $signatures) {
            throw new SignatureVerificationException('A header of the signature is missing.');
        }

        $key = base64_decode(str_starts_with($secret, 'whsec_') ? substr($secret, 6) : $secret, true);
        // Anyone can sign with an empty secret.
        if (false === $key || '' === $key) {
            throw new SignatureVerificationException('The secret is empty or badly copied.');
        }

        $expected = 'v1,'.base64_encode(hash_hmac('sha256', $id.'.'.$timestamp.'.'.$payload, $key, true));
        $isValid = false;
        foreach (explode(' ', $signatures) as $signature) {
            $isValid = hash_equals($expected, $signature) || $isValid;
        }
        if (!$isValid) {
            throw new SignatureVerificationException('The signature does not match the message.');
        }
        if (abs(time() - (int) $timestamp) > $tolerance) {
            throw new SignatureVerificationException('The message is too old.');
        }

        $message = json_decode($payload, true, flags: \JSON_THROW_ON_ERROR);

        return new WebhookEvent($id, $message['type'], new \DateTimeImmutable($message['timestamp']), $message['data']);
    }
}
