<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Tests\Acceptance;

use Spiral\RoadRunner\Jobs\Options;
use Spiral\RoadRunner\Jobs\Queue\BoltdbCreateInfo;
use Spiral\RoadRunner\Jobs\Queue\MemoryCreateInfo;
use Spiral\RoadRunner\Jobs\QueueInterface;
use Spiral\RoadRunner\Jobs\Tests\Acceptance\Support\RoadRunner;
use Testo\Assert;
use Testo\Test;

/**
 * Tasks pushed by the client and consumed by a PHP worker under a real RoadRunner server.
 *
 * The worker (Fixture/worker.php) logs every delivery and answers as the payload's `action` says.
 */
#[Test]
final class DeliveryTest
{
    public function deliversPushedTaskToWorker(): void
    {
        $rr = RoadRunner::get();
        $queue = $rr->jobs()->connect(RoadRunner::STATIC_PIPELINE);
        $token = self::token();

        $queued = $queue->push('ping', self::payload($token), new Options());

        [$delivery] = $rr->waitDeliveries(self::byToken($token));
        Assert::same($delivery['id'], $queued->getId());
        Assert::same($delivery['name'], 'ping');
        Assert::same($delivery['payload'], self::payload($token));
        Assert::same($delivery['pipeline'], RoadRunner::STATIC_PIPELINE);
        Assert::same($delivery['driver'], 'memory');
        Assert::same($queued->getPipeline(), RoadRunner::STATIC_PIPELINE);
    }

    public function deliversHeaders(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue();
        $token = self::token();
        $task = $queue->create('with-headers', self::payload($token))
            ->withHeader('x-single', 'one')
            ->withHeader('x-multi', ['a', 'b']);

        $queue->dispatch($task);

        [$delivery] = $rr->waitDeliveries(self::byToken($token));
        Assert::array($delivery['headers'])->hasKeys('x-single', 'x-multi');
        Assert::same($delivery['headers']['x-single'], ['one']);
        Assert::same($delivery['headers']['x-multi'], ['a', 'b']);
    }

    public function deliversBatch(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue();
        $tokens = [self::token(), self::token(), self::token()];

        $queued = $queue->dispatchMany(...\array_map(
            static fn(string $token) => $queue->create('batch', self::payload($token)),
            $tokens,
        ));

        $deliveries = $rr->waitDeliveries(
            static fn(array $entry): bool => \in_array($entry['token'], $tokens, true),
            \count($tokens),
        );
        Assert::array(\array_column($deliveries, 'token'))->sameElementsAs($tokens);
        Assert::array(\array_column($deliveries, 'id'))->sameElementsAs(\array_map(
            static fn($task) => $task->getId(),
            [...$queued],
        ));
    }

    public function deliversToCreatedBoltdbPipeline(): void
    {
        $rr = RoadRunner::get();
        $name = 'boltdb-' . \bin2hex(\random_bytes(4));
        $queue = $rr->jobs()->create(new BoltdbCreateInfo($name, file: $rr->dir() . "/$name.db"));
        $queue->resume();
        $token = self::token();

        $queue->push('persistent', self::payload($token));

        [$delivery] = $rr->waitDeliveries(self::byToken($token));
        Assert::same($delivery['pipeline'], $name);
        Assert::same($delivery['driver'], 'boltdb');
    }

    public function delaysTask(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue();
        $token = self::token();
        $pushedAt = \microtime(true);

        $queue->push('delayed', self::payload($token), new Options(delay: 2));

        [$delivery] = $rr->waitDeliveries(self::byToken($token));
        Assert::numeric($delivery['time'] - $pushedAt)->greaterThanOrEqual(1.5);
    }

    public function appliesQueueDefaultOptions(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue()->withDefaultOptions(new Options(delay: 2));
        $token = self::token();
        $pushedAt = \microtime(true);

        $queue->push('delayed-by-default', self::payload($token));

        [$delivery] = $rr->waitDeliveries(self::byToken($token));
        Assert::numeric($delivery['time'] - $pushedAt)->greaterThanOrEqual(1.5);
    }

    public function holdsTasksWhilePaused(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue();
        $token = self::token();
        $queue->pause();

        $queue->push('held', self::payload($token));
        \usleep(1_500_000);
        $whilePaused = $rr->deliveries(self::byToken($token));
        $queue->resume();

        Assert::blank($whilePaused);
        Assert::count($rr->waitDeliveries(self::byToken($token)), 1);
    }

    public function requeuesTaskWithHeaders(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue();
        $token = self::token();

        $queue->push('retry', self::payload($token, 'requeue-once'));

        [$first, $second] = $rr->waitDeliveries(self::byToken($token), 2);
        Assert::false(isset($first['headers']['x-retry']));
        Assert::same($second['headers']['x-retry'] ?? null, ['1']);
    }

    public function redeliversNackedTask(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue();
        $token = self::token();

        $queue->push('nack', self::payload($token, 'nack-redeliver-once'));

        $deliveries = $rr->waitDeliveries(self::byToken($token), 2);
        Assert::same(\array_column($deliveries, 'attempt'), [1, 2]);
    }

    public function dropsNackedTaskWithoutRedelivery(): void
    {
        $rr = RoadRunner::get();
        $queue = self::memoryQueue();
        $rejected = self::token();
        $marker = self::token();

        $queue->push('reject', self::payload($rejected, 'nack'));
        $rr->waitDeliveries(self::byToken($rejected));
        $queue->push('marker', self::payload($marker));
        $rr->waitDeliveries(self::byToken($marker));
        \usleep(500_000);

        Assert::count($rr->deliveries(self::byToken($rejected)), 1);
    }

    /**
     * A new pipeline, already consumed: RoadRunner does not consume a declared pipeline until it is resumed.
     */
    private static function memoryQueue(): QueueInterface
    {
        $queue = RoadRunner::get()->jobs()->create(new MemoryCreateInfo('memory-' . \bin2hex(\random_bytes(4))));
        $queue->resume();

        return $queue;
    }

    private static function token(): string
    {
        return \bin2hex(\random_bytes(8));
    }

    private static function payload(string $token, string $action = 'ack'): string
    {
        return \json_encode(['token' => $token, 'action' => $action], \JSON_THROW_ON_ERROR);
    }

    /**
     * @return \Closure(array<string, mixed>): bool
     */
    private static function byToken(string $token): \Closure
    {
        return static fn(array $entry): bool => $entry['token'] === $token;
    }
}
