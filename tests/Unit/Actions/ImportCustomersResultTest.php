<?php

declare(strict_types=1);

use Bunce\Laravel\Actions\ImportCustomersResult;

it('starts empty', function (): void {
    $result = new ImportCustomersResult;

    expect($result->imported)->toBe(0)
        ->and($result->failed)->toBe(0)
        ->and($result->skipped)->toBe(0)
        ->and($result->errors)->toBe([])
        ->and($result->skipReasons)->toBe([])
        ->and($result->stoppedBy)->toBeNull()
        ->and($result->hasFailures())->toBeFalse();
});

it('has failures when rows were rejected', function (): void {
    expect((new ImportCustomersResult(imported: 3, failed: 1, errors: ['Row 2 is invalid.']))->hasFailures())->toBeTrue();
});

it('has failures when the import stopped early', function (): void {
    expect((new ImportCustomersResult(stoppedBy: 'The Bunce API answered with status 500.'))->hasFailures())->toBeTrue();
});

it('has no failures when rows were only skipped', function (): void {
    expect((new ImportCustomersResult(imported: 3, skipped: 2))->hasFailures())->toBeFalse();
});
