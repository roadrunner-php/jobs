<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Task;

/**
 * @psalm-immutable
 * @psalm-allow-private-mutation
 */
abstract class Task implements TaskInterface
{
    use HeadersTrait;

    /**
     * @param non-empty-string $name
     * @param array<non-empty-string, array<string>> $headers
     */
    public function __construct(
        protected readonly string $name,
        protected readonly string|\Stringable $payload,
        array $headers = [],
    ) {
        \assert($this->name !== '', 'Precondition [job !== ""] failed');

        $this->headers = $headers;
    }

    /**
     * @return non-empty-string
     */
    #[\Override]
    public function getName(): string
    {
        return $this->name;
    }

    #[\Override]
    public function getPayload(): string
    {
        /** @psalm-suppress ImpureMethodCall A Stringable payload is expected to render without side effects. */
        return (string) $this->payload;
    }
}
