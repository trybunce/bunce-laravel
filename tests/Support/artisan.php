<?php

declare(strict_types=1);

use Illuminate\Testing\PendingCommand;
use Orchestra\Testbench\TestCase;
use Pest\TestSuite;

/**
 * Runs an Artisan command through the running test case, so a test can chain the expectations of PendingCommand.
 *
 * @param  array<string, mixed>  $parameters
 */
function artisan(string $command, array $parameters = []): PendingCommand
{
    $test = TestSuite::getInstance()->test;
    assert($test instanceof TestCase);

    $pending = $test->artisan($command, $parameters);
    assert($pending instanceof PendingCommand);

    return $pending;
}
