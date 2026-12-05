<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Queue\Kafka;

/**
 * @internal
 */
final class Duration
{
    public static function format(\DateInterval $interval): string
    {
        if (\is_int($interval->days)) {
            $days = $interval->days;
        } else {
            if ($interval->y !== 0 || $interval->m !== 0) {
                throw new \InvalidArgumentException('Calendar year and month components are not supported in Kafka durations.');
            }
            $days = $interval->d;
        }

        $totalMicroseconds = (
            ($days * 86_400)
            + ($interval->h * 3_600)
            + ($interval->i * 60)
            + $interval->s
        ) * 1_000_000 + (int) \round($interval->f * 1_000_000.0);

        if ($interval->invert === 1) {
            $totalMicroseconds = -$totalMicroseconds;
        }

        if ($totalMicroseconds === 0) {
            return '0s';
        }

        $prefix = $totalMicroseconds < 0 ? '-' : '';
        $absMicroseconds = \abs($totalMicroseconds);
        $seconds = \intdiv($absMicroseconds, 1_000_000);
        $microseconds = $absMicroseconds % 1_000_000;

        if ($microseconds === 0) {
            return $prefix . $seconds . 's';
        }

        $sub = $microseconds % 1_000 === 0
            ? \intdiv($microseconds, 1_000) . 'ms'
            : $microseconds . 'us';

        return $seconds === 0 ? $prefix . $sub : $prefix . $seconds . 's' . $sub;
    }
}
