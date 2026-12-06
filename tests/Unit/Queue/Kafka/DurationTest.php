<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Tests\Unit\Queue\Kafka;

use Spiral\RoadRunner\Jobs\Queue\Kafka\Duration;
use Testo\Assert;
use Testo\Expect;
use Testo\Test;

#[Test]
final class DurationTest
{
    public function testFormatWholeUnits(): void
    {
        Assert::same(Duration::format(new \DateInterval('PT0S')), '0s');
        Assert::same(Duration::format(new \DateInterval('PT10S')), '10s');
        Assert::same(Duration::format(new \DateInterval('PT2M')), '120s');
        Assert::same(Duration::format(new \DateInterval('PT1M30S')), '90s');
        Assert::same(Duration::format(new \DateInterval('PT1H')), '3600s');
        Assert::same(Duration::format(new \DateInterval('P1D')), '86400s');
        Assert::same(Duration::format(new \DateInterval('P1DT1H1M1S')), '90061s');
    }

    public function testFormatSubSecondUnits(): void
    {
        $halfSec = new \DateInterval('PT0S');
        $halfSec->f = 0.5;
        Assert::same(Duration::format($halfSec), '500ms');

        $maxMs = new \DateInterval('PT0S');
        $maxMs->f = 0.999;
        Assert::same(Duration::format($maxMs), '999ms');

        $secAndMs = new \DateInterval('PT1S');
        $secAndMs->f = 0.25;
        Assert::same(Duration::format($secAndMs), '1s250ms');

        $microOnly = new \DateInterval('PT0S');
        $microOnly->f = 0.0005;
        Assert::same(Duration::format($microOnly), '500us');

        $secAndMicro = new \DateInterval('PT2S');
        $secAndMicro->f = 0.0005;
        Assert::same(Duration::format($secAndMicro), '2s500us');

        $negative = new \DateInterval('PT5S');
        $negative->invert = 1;
        Assert::same(Duration::format($negative), '-5s');

        $negativeSub = new \DateInterval('PT0S');
        $negativeSub->f = 0.5;
        $negativeSub->invert = 1;
        Assert::same(Duration::format($negativeSub), '-500ms');

        $negativeZero = new \DateInterval('PT0S');
        $negativeZero->invert = 1;
        Assert::same(Duration::format($negativeZero), '0s');

        $signed = \DateInterval::createFromDateString('-1 second -500 milliseconds');
        Assert::same(Duration::format($signed), '-1s500ms');

        $mixed = \DateInterval::createFromDateString('1 second -500 milliseconds');
        Assert::same(Duration::format($mixed), '500ms');
    }

    public function testFormatDiffIntervalUsesTotalDays(): void
    {
        $forward = (new \DateTimeImmutable('2026-01-01 00:00:00'))
            ->diff(new \DateTimeImmutable('2026-02-04 02:30:00'));
        Assert::same(Duration::format($forward), '2946600s');

        $reverse = (new \DateTimeImmutable('2026-02-04 00:00:00'))
            ->diff(new \DateTimeImmutable('2026-01-01 00:00:00'));
        Assert::same(Duration::format($reverse), '-2937600s');
    }

    public function testFormatRejectsUnresolvedMonth(): void
    {
        Expect::exception(\InvalidArgumentException::class);

        Duration::format(new \DateInterval('P1M'));
    }

    public function testFormatRejectsUnresolvedYear(): void
    {
        Expect::exception(\InvalidArgumentException::class);

        Duration::format(new \DateInterval('P1Y'));
    }

    public function testFormatMaxGoDuration(): void
    {
        $max = new \DateInterval('PT9223372036S');
        $max->f = 0.854775;
        Assert::same(Duration::format($max), '9223372036s854775us');

        $max->invert = 1;
        Assert::same(Duration::format($max), '-9223372036s854775us');
    }

    public function testFormatRejectsDurationBeyondGoRange(): void
    {
        Expect::exception(\InvalidArgumentException::class);

        $tooLong = new \DateInterval('PT9223372036S');
        $tooLong->f = 0.854776;
        Duration::format($tooLong);
    }

    public function testFormatRejectsDaysBeyondGoRange(): void
    {
        Expect::exception(\InvalidArgumentException::class);

        Duration::format(new \DateInterval('P200000D'));
    }

    public function testFormatRejectsIntegerOverflow(): void
    {
        Expect::exception(\InvalidArgumentException::class);

        Duration::format(new \DateInterval('P400000000D'));
    }
}
