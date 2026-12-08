<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Segments\UpdateSegmentData;

it('converts every field to the API shape', function (): void {
    expect((new UpdateSegmentData(name: 'New Segment Name', description: 'Updated Segment Description'))->toArray())
        ->toBe(['name' => 'New Segment Name', 'description' => 'Updated Segment Description']);
});

it('drops null fields', function (): void {
    expect((new UpdateSegmentData(name: 'New Segment Name'))->toArray())->toBe(['name' => 'New Segment Name'])
        ->and((new UpdateSegmentData(description: 'Updated Segment Description'))->toArray())
        ->toBe(['description' => 'Updated Segment Description'])
        ->and((new UpdateSegmentData)->toArray())->toBe([]);
});

it('keeps fields that are empty but not null', function (): void {
    expect((new UpdateSegmentData(name: '0', description: ''))->toArray())->toBe(['name' => '0', 'description' => '']);
});
