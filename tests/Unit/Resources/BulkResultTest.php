<?php

declare(strict_types=1);

use Bunce\Laravel\Resources\BulkResult;

it('holds the saved rows and the errors', function (): void {
    $result = new BulkResult(
        [['customer_id' => 'c1'], ['customer_id' => 'c2']],
        [2 => 'The email is invalid.', 'c3' => 'The customer id is taken.'],
    );

    expect($result->saved)->toBe([['customer_id' => 'c1'], ['customer_id' => 'c2']])
        ->and($result->errors)->toBe([2 => 'The email is invalid.', 'c3' => 'The customer id is taken.']);
});

it('reports errors only when there are some', function (): void {
    expect((new BulkResult([['customer_id' => 'c1']], []))->hasErrors())->toBeFalse()
        ->and((new BulkResult([], ['row 1' => 'Failed.']))->hasErrors())->toBeTrue();
});
