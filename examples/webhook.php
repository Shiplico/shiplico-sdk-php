<?php

/**
 * A page that receives the webhooks of Shiplico.
 */
require __DIR__.'/../vendor/autoload.php';

try {
    $event = Shiplico\Webhook::constructEvent((string) file_get_contents('php://input'), getallheaders(), (string) getenv('SHIPLICO_WEBHOOK_SECRET'));
} catch (Shiplico\Exception\SignatureVerificationException) {
    http_response_code(401);
    exit;
}

// The same message can arrive twice: save $event->id and ignore the second one.
if (Shiplico\WebhookEvent::LABEL_CREATED === $event->type && !$event->data['simulated']) {
    error_log($event->data['order']['reference'].' leaves with the number '.$event->data['trackingNumber']);
}
http_response_code(204);
