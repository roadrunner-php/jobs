<?php

declare(strict_types=1);

namespace Spiral\RoadRunner\Jobs\Tests\Acceptance\Support;

use Spiral\Goridge\RPC\RPC;
use Spiral\Goridge\RPC\RPCInterface;
use Spiral\RoadRunner\Jobs\Jobs;
use Testo\Core\Exception\SkipTest;

/**
 * A real RoadRunner server with the Jobs plugin, shared by every acceptance test of a run.
 *
 * Started on the first {@see self::get()} and stopped when the test process exits. The binary is taken from the
 * `RR_BINARY` environment variable, else from `rr`/`rr.exe` in the project root; without one the tests are skipped.
 */
final class RoadRunner
{
    public const STATIC_PIPELINE = 'static-memory';
    private const START_TIMEOUT = 30.0;

    private static ?self $instance = null;

    /** @var resource */
    private $process;

    private function __construct(
        private readonly string $dir,
        private readonly string $rpcAddress,
        private readonly string $deliveryLog,
        private readonly string $serverLog,
    ) {}

    public static function get(): self
    {
        return self::$instance ??= self::start(self::binary());
    }

    public function rpc(): RPCInterface
    {
        return RPC::create($this->rpcAddress);
    }

    public function jobs(): Jobs
    {
        return new Jobs($this->rpc());
    }

    /**
     * A directory removed together with the server.
     */
    public function dir(): string
    {
        return $this->dir;
    }

    /**
     * Waits until the worker has logged at least `$count` deliveries matching `$filter`.
     *
     * @param callable(array<string, mixed>): bool $filter
     * @param positive-int $count
     * @return list<array<string, mixed>> Every matching delivery logged so far, in delivery order.
     */
    public function waitDeliveries(callable $filter, int $count = 1, float $timeout = 15.0): array
    {
        $deadline = \microtime(true) + $timeout;
        do {
            $found = $this->deliveries($filter);
            if (\count($found) >= $count) {
                return $found;
            }

            \usleep(50_000);
        } while (\microtime(true) < $deadline);

        throw new \RuntimeException(\sprintf(
            "Expected %d deliveries, got %d in %.1f s.\nRoadRunner log:\n%s",
            $count,
            \count($found),
            $timeout,
            $this->serverOutput(),
        ));
    }

    /**
     * @param callable(array<string, mixed>): bool $filter
     * @return list<array<string, mixed>>
     */
    public function deliveries(callable $filter): array
    {
        \clearstatcache(true, $this->deliveryLog);
        $lines = \is_file($this->deliveryLog)
            ? \file($this->deliveryLog, \FILE_IGNORE_NEW_LINES | \FILE_SKIP_EMPTY_LINES)
            : [];

        $result = [];
        foreach ($lines ?: [] as $line) {
            /** @var array<string, mixed> $entry */
            $entry = \json_decode($line, true, 512, \JSON_THROW_ON_ERROR);
            $filter($entry) and $result[] = $entry;
        }

        return $result;
    }

    public function serverOutput(): string
    {
        return \is_file($this->serverLog) ? (string) \file_get_contents($this->serverLog) : '';
    }

    private static function binary(): string
    {
        $configured = \getenv('RR_BINARY');
        if (\is_string($configured) && $configured !== '') {
            \is_file($configured) or throw new \RuntimeException("RR_BINARY points to a missing file: $configured");
            return \realpath($configured);
        }

        $root = \dirname(__DIR__, 3);
        foreach (['rr.exe', 'rr'] as $name) {
            if (\is_file("$root/$name")) {
                return "$root/$name";
            }
        }

        throw new SkipTest('No RoadRunner binary: set RR_BINARY or put rr into the project root.');
    }

    private static function start(string $binary): self
    {
        $dir = \sys_get_temp_dir() . \DIRECTORY_SEPARATOR . 'rr-jobs-acceptance-' . \bin2hex(\random_bytes(4));
        \mkdir($dir, 0777, true);

        $self = new self(
            dir: $dir,
            rpcAddress: 'tcp://127.0.0.1:' . self::freePort(),
            deliveryLog: $dir . \DIRECTORY_SEPARATOR . 'deliveries.jsonl',
            serverLog: $dir . \DIRECTORY_SEPARATOR . 'rr.log',
        );

        $config = $dir . \DIRECTORY_SEPARATOR . '.rr.yaml';
        \file_put_contents($config, $self->config());

        $env = \getenv();
        $env['JOBS_ACCEPTANCE_LOG'] = $self->deliveryLog;

        $process = \proc_open(
            [$binary, 'serve', '-c', $config, '-w', $dir],
            [
                0 => ['pipe', 'r'],
                1 => ['file', $self->serverLog, 'a'],
                2 => ['file', $self->serverLog, 'a'],
            ],
            $pipes,
            $dir,
            $env,
        );
        \is_resource($process) or throw new \RuntimeException("Can not start $binary");
        $self->process = $process;

        // Stops the server even when a test fails or the run is interrupted
        \register_shutdown_function($self->stop(...));

        $self->waitReady();

        return $self;
    }

    private static function freePort(): int
    {
        $socket = \stream_socket_server('tcp://127.0.0.1:0', $errno, $error)
            or throw new \RuntimeException("Can not reserve a port: $error");
        $name = (string) \stream_socket_get_name($socket, false);
        \fclose($socket);

        return (int) \substr($name, \strrpos($name, ':') + 1);
    }

    private static function removeDir(string $dir): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            /** @var \SplFileInfo $item */
            $item->isDir() ? @\rmdir($item->getPathname()) : @\unlink($item->getPathname());
        }

        // On Windows the worker outlives a terminated rr for a moment and keeps the directory busy
        $deadline = \microtime(true) + 5.0;
        while (!@\rmdir($dir) && \is_dir($dir) && \microtime(true) < $deadline) {
            \usleep(100_000);
        }
    }

    private function config(): string
    {
        $worker = \str_replace('\\', '/', \dirname(__DIR__) . '/Fixture/worker.php');
        $php = \str_replace('\\', '/', \PHP_BINARY);
        $rpc = $this->rpcAddress;
        $static = self::STATIC_PIPELINE;

        return <<<YAML
            version: '3'

            rpc:
              listen: '$rpc'

            server:
              command: ['$php', '$worker']
              relay: pipes

            logs:
              mode: production
              level: warn
              encoding: console

            jobs:
              pool:
                num_workers: 1
                allocate_timeout: 60s
                destroy_timeout: 5s
              pipelines:
                $static:
                  driver: memory
                  config:
                    priority: 10
                    prefetch: 100
              consume: ['$static']

            YAML;
    }

    private function waitReady(): void
    {
        $deadline = \microtime(true) + self::START_TIMEOUT;
        do {
            \proc_get_status($this->process)['running'] or throw new \RuntimeException(
                "RoadRunner exited on start:\n" . $this->serverOutput(),
            );

            try {
                \iterator_to_array($this->jobs());
                return;
            } catch (\Throwable) {
                \usleep(100_000);
            }
        } while (\microtime(true) < $deadline);

        $this->stop();
        throw new \RuntimeException("RoadRunner did not answer over RPC:\n" . $this->serverOutput());
    }

    private function stop(): void
    {
        if (!\is_resource($this->process)) {
            return;
        }

        \proc_terminate($this->process);
        $deadline = \microtime(true) + 10.0;
        while (\proc_get_status($this->process)['running'] && \microtime(true) < $deadline) {
            \usleep(50_000);
        }

        \proc_get_status($this->process)['running'] and \proc_terminate($this->process, 9);
        \proc_close($this->process);
        self::removeDir($this->dir);
    }
}
