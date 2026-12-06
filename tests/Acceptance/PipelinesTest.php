<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Tests\Acceptance;

use Spiral\RoadRunner\Jobs\Exception\JobsException;
use Spiral\RoadRunner\Jobs\Queue;
use Spiral\RoadRunner\Jobs\Queue\BoltdbCreateInfo;
use Spiral\RoadRunner\Jobs\Queue\MemoryCreateInfo;
use Spiral\RoadRunner\Jobs\Tests\Acceptance\Support\RoadRunner;
use Testo\Assert;
use Testo\Core\Exception\SkipTest;
use Testo\Expect;
use Testo\Skip;
use Testo\Test;

/**
 * Pipeline management over RPC against a real RoadRunner server.
 *
 * RoadRunner does not consume a declared pipeline until it is resumed, so a created queue starts paused.
 */
#[Test]
final class PipelinesTest
{
    public function listsPipelineDeclaredInConfig(): void
    {
        $jobs = RoadRunner::get()->jobs();

        $queues = \iterator_to_array($jobs);

        Assert::array($queues)->hasKeys(RoadRunner::STATIC_PIPELINE);
        Assert::same($queues[RoadRunner::STATIC_PIPELINE]->getName(), RoadRunner::STATIC_PIPELINE);
        Assert::same($jobs->count(), \count($queues));
        Assert::false($queues[RoadRunner::STATIC_PIPELINE]->isPaused());
    }

    public function createsMemoryPipeline(): void
    {
        $jobs = RoadRunner::get()->jobs();
        $name = self::uniqueName();

        $queue = $jobs->create(new MemoryCreateInfo($name, priority: 5, prefetch: 10));

        Assert::same($queue->getName(), $name);
        Assert::array(\iterator_to_array($jobs))->hasKeys($name);
        Assert::true($queue->isPaused());
    }

    public function createsBoltdbPipeline(): void
    {
        $rr = RoadRunner::get();
        $name = self::uniqueName();
        $file = $rr->dir() . "/$name.db";

        $rr->jobs()->create(new BoltdbCreateInfo($name, file: $file));

        Assert::array(\iterator_to_array($rr->jobs()))->hasKeys($name);
        Assert::true(\is_file($file));
    }

    #[Skip('BoltdbCreateInfo sends permissions as a decimal string, RoadRunner parses them as octal, see https://github.com/roadrunner-php/jobs/issues/98')]
    public function createsBoltdbFileWithGivenPermissions(): void
    {
        if (\PHP_OS_FAMILY === 'Windows') {
            throw new SkipTest('File permissions are not observable on Windows');
        }

        $rr = RoadRunner::get();
        $name = self::uniqueName();
        $file = $rr->dir() . "/$name.db";

        $rr->jobs()->create(new BoltdbCreateInfo($name, file: $file, permissions: 0640));

        Assert::same(\fileperms($file) & 0777, 0640);
    }

    public function rejectsDuplicatePipeline(): never
    {
        $jobs = RoadRunner::get()->jobs();
        $name = self::uniqueName();
        $jobs->create(new MemoryCreateInfo($name));

        Expect::exception(JobsException::class)->withMessageContaining('already exists');

        $jobs->create(new MemoryCreateInfo($name));
    }

    public function reportsPipelineStat(): void
    {
        $name = self::uniqueName();
        $queue = RoadRunner::get()->jobs()->create(new MemoryCreateInfo($name, priority: 7));
        \assert($queue instanceof Queue);

        $declared = $queue->getPipelineStat();
        $queue->resume();
        $resumed = $queue->getPipelineStat();

        Assert::notBlank($declared);
        Assert::same($declared->getPipeline(), $name);
        Assert::same($declared->getDriver(), 'memory');
        Assert::same($declared->getPriority(), 7);
        Assert::false($declared->getReady());
        Assert::notBlank($resumed);
        Assert::true($resumed->getReady());
    }

    public function reportsNoStatForUnknownPipeline(): void
    {
        $queue = RoadRunner::get()->jobs()->connect(self::uniqueName());
        \assert($queue instanceof Queue);

        $stat = $queue->getPipelineStat();

        Assert::null($stat);
        Assert::false($queue->isPaused());
    }

    public function pausesAndResumesQueue(): void
    {
        $queue = RoadRunner::get()->jobs()->create(new MemoryCreateInfo(self::uniqueName()));

        $queue->resume();
        $resumed = $queue->isPaused();
        $queue->pause();

        Assert::false($resumed);
        Assert::true($queue->isPaused());
    }

    public function pausesAndResumesSeveralQueuesAtOnce(): void
    {
        $jobs = RoadRunner::get()->jobs();
        $first = $jobs->create(new MemoryCreateInfo(self::uniqueName()));
        $second = $jobs->create(new MemoryCreateInfo(self::uniqueName()));

        $jobs->resume($first, $second->getName());
        $resumed = [$first->isPaused(), $second->isPaused()];
        $jobs->pause($first->getName(), $second);

        Assert::same($resumed, [false, false]);
        Assert::same([$first->isPaused(), $second->isPaused()], [true, true]);
    }

    public function rejectsPushToUnknownPipeline(): never
    {
        $queue = RoadRunner::get()->jobs()->connect(self::uniqueName());

        Expect::exception(JobsException::class);

        $queue->push('task', '{}');
    }

    public function rejectsPauseOfUnknownPipeline(): never
    {
        $jobs = RoadRunner::get()->jobs();

        Expect::exception(JobsException::class);

        $jobs->pause(self::uniqueName());
    }

    /**
     * @return non-empty-string
     */
    private static function uniqueName(): string
    {
        return 'pipeline-' . \bin2hex(\random_bytes(4));
    }
}
