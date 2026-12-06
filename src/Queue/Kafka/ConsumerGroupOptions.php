<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Queue\Kafka;

final class ConsumerGroupOptions implements \JsonSerializable
{
    public const BLOCK_REBALANCE_ON_POLL_DEFAULT_VALUE = false;

    /**
     * @param non-empty-string|null $groupId sets the group to consume. Required if using group consumer.
     * @param bool $blockRebalanceOnPoll switches the client to block rebalances whenever you poll.
     * @param non-empty-string|null $instanceId sets the static member instance ID for the consumer group.
     * @param \DateInterval|null $sessionTimeout sets the consumer group session timeout. Requires RoadRunner 3.4.0 or later.
     * @param \DateInterval|null $rebalanceTimeout sets the consumer group rebalance timeout. Requires RoadRunner 3.4.0 or later.
     * @param \DateInterval|null $heartbeatInterval sets the consumer group heartbeat interval. Requires RoadRunner 3.4.0 or later.
     * @param array<GroupBalancer>|null $balancers sets the ordered list of partition assignment strategies.
     */
    public function __construct(
        public readonly ?string $groupId = null,
        public bool $blockRebalanceOnPoll = self::BLOCK_REBALANCE_ON_POLL_DEFAULT_VALUE,
        public readonly ?string $instanceId = null,
        public readonly ?\DateInterval $sessionTimeout = null,
        public readonly ?\DateInterval $rebalanceTimeout = null,
        public readonly ?\DateInterval $heartbeatInterval = null,
        public readonly ?array $balancers = null,
    ) {}

    #[\Override]
    public function jsonSerialize(): array
    {
        $data = [
            'group_id' => $this->groupId,
            'block_rebalance_on_poll' => $this->blockRebalanceOnPoll,
        ];

        if ($this->instanceId !== null) {
            $data['instance_id'] = $this->instanceId;
        }

        if ($this->sessionTimeout !== null) {
            $data['session_timeout'] = Duration::format($this->sessionTimeout);
        }

        if ($this->rebalanceTimeout !== null) {
            $data['rebalance_timeout'] = Duration::format($this->rebalanceTimeout);
        }

        if ($this->heartbeatInterval !== null) {
            $data['heartbeat_interval'] = Duration::format($this->heartbeatInterval);
        }

        if ($this->balancers !== null && $this->balancers !== []) {
            # Keys other than 0..n-1 would make json_encode emit an object, which RR rejects.
            $data['balancers'] = \array_values(\array_map(
                static fn(GroupBalancer $balancer): string => $balancer->value,
                $this->balancers,
            ));
        }

        return $data;
    }
}
