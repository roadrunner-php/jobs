<?php

declare(strict_types=1);

use Testo\Application\Config\ApplicationConfig;
use Testo\Application\Config\FinderConfig;
use Testo\Application\Config\SuiteConfig;
use Testo\Bridge\Mockery\MockeryPlugin;

return new ApplicationConfig(
    src: ['src'],
    suites: [
        new SuiteConfig(
            name: 'Unit',
            location: ['tests/Unit'],
        ),
        # Runs a real RoadRunner binary (RR_BINARY); without one the tests are skipped
        new SuiteConfig(
            name: 'Acceptance',
            location: new FinderConfig(
                include: ['tests/Acceptance'],
                exclude: ['tests/Acceptance/Fixture'],
            ),
        ),
    ],
    plugins: [
        new MockeryPlugin(),
    ],
);
