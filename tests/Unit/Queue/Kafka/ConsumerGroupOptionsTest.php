<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Tests\Unit\Queue\Kafka;

use Spiral\RoadRunner\Jobs\Queue\Kafka\ConsumerGroupOptions;
use Spiral\RoadRunner\Jobs\Queue\Kafka\GroupBalancer;
use Testo\Assert;
use Testo\Test;

#[Test]
final class ConsumerGroupOptionsTest
{
    public function testJsonSerialize(): void
    {
        $options = new ConsumerGroupOptions('my-group', true);

        $expected = [
            'group_id' => 'my-group',
            'block_rebalance_on_poll' => true,
        ];

        Assert::equals($options->jsonSerialize(), $expected);
    }

    public function testDefaultBlockRebalanceOnPoll(): void
    {
        $options = new ConsumerGroupOptions('my-group');

        Assert::false($options->blockRebalanceOnPoll);
    }

    public function testNullableGroupId(): void
    {
        $options = new ConsumerGroupOptions();

        Assert::null($options->groupId);
        Assert::null($options->instanceId);
        Assert::null($options->sessionTimeout);
        Assert::null($options->rebalanceTimeout);
        Assert::null($options->heartbeatInterval);
        Assert::null($options->balancers);
    }

    public function testJsonSerializeWithTimingInstanceIdAndBalancers(): void
    {
        $options = new ConsumerGroupOptions(
            groupId: 'my-group',
            blockRebalanceOnPoll: true,
            instanceId: 'pod-0',
            sessionTimeout: new \DateInterval('PT2M'),
            rebalanceTimeout: new \DateInterval('PT1M30S'),
            heartbeatInterval: new \DateInterval('PT10S'),
            balancers: [
                GroupBalancer::CooperativeSticky,
                GroupBalancer::Sticky,
                GroupBalancer::Range,
                GroupBalancer::RoundRobin,
            ],
        );

        Assert::same($options->instanceId, 'pod-0');
        Assert::same($options->balancers, [
            GroupBalancer::CooperativeSticky,
            GroupBalancer::Sticky,
            GroupBalancer::Range,
            GroupBalancer::RoundRobin,
        ]);

        Assert::equals($options->jsonSerialize(), [
            'group_id' => 'my-group',
            'block_rebalance_on_poll' => true,
            'instance_id' => 'pod-0',
            'session_timeout' => '120s',
            'rebalance_timeout' => '90s',
            'heartbeat_interval' => '10s',
            'balancers' => ['cooperative_sticky', 'sticky', 'range', 'roundrobin'],
        ]);
    }

    public function testEmptyBalancersOmittedFromJson(): void
    {
        $options = new ConsumerGroupOptions(
            groupId: 'my-group',
            balancers: [],
        );

        Assert::equals($options->jsonSerialize(), [
            'group_id' => 'my-group',
            'block_rebalance_on_poll' => false,
        ]);
    }

    public function testBalancersSerializeAsJsonList(): void
    {
        $options = new ConsumerGroupOptions(
            groupId: 'my-group',
            balancers: [1 => GroupBalancer::Range, 'fallback' => GroupBalancer::Sticky],
        );

        Assert::same(
            \json_encode($options),
            '{"group_id":"my-group","block_rebalance_on_poll":false,"balancers":["range","sticky"]}',
        );
    }
}
