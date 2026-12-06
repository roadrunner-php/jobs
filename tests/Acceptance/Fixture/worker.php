<?php

/**
 * Jobs worker started by RoadRunner in the acceptance suite.
 *
 * Every delivery is appended to the JSON Lines file named by `JOBS_ACCEPTANCE_LOG` before the worker answers.
 * The payload is a JSON object; its `action` tells how to answer:
 *  - `ack` (default);
 *  - `nack` — reject without redelivery;
 *  - `requeue-once` — requeue with an `x-retry` header, ack the delivery that carries it;
 *  - `nack-redeliver-once` — nack with redelivery, ack the next delivery of the same `token`.
 */

declare(strict_types=1);

use Spiral\RoadRunner\Jobs\Consumer;

require \dirname(__DIR__, 3) . '/vendor/autoload.php';

$log = (string) \getenv('JOBS_ACCEPTANCE_LOG');
$consumer = new Consumer();
/** @var array<string, int<1, max>> $attempts */
$attempts = [];

while ($task = $consumer->waitTask()) {
    /** @var array<string, mixed> $data */
    $data = \json_decode($task->getPayload(), true) ?: [];
    $token = (string) ($data['token'] ?? $task->getId());
    $attempt = $attempts[$token] = ($attempts[$token] ?? 0) + 1;
    $action = (string) ($data['action'] ?? 'ack');

    \file_put_contents($log, \json_encode([
        'id' => $task->getId(),
        'token' => $token,
        'attempt' => $attempt,
        'name' => $task->getName(),
        'payload' => $task->getPayload(),
        'pipeline' => $task->getPipeline(),
        'queue' => $task->getQueue(),
        'driver' => $task->getDriver()->value,
        'headers' => $task->getHeaders(),
        'time' => \microtime(true),
    ], \JSON_THROW_ON_ERROR) . "\n", \FILE_APPEND | \LOCK_EX);

    match ($action) {
        'nack' => $task->nack('rejected by the test'),
        'requeue-once' => $task->hasHeader('x-retry')
            ? $task->ack()
            : $task->withHeader('x-retry', '1')->requeue('requeued by the test'),
        'nack-redeliver-once' => $attempt === 1
            ? $task->nack('redelivered by the test', redelivery: true)
            : $task->ack(),
        default => $task->ack(),
    };
}
