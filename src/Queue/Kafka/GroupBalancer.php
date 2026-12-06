<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Queue\Kafka;

enum GroupBalancer: string
{
    case Range = 'range';
    case RoundRobin = 'roundrobin';
    case Sticky = 'sticky';
    case CooperativeSticky = 'cooperative_sticky';
}
