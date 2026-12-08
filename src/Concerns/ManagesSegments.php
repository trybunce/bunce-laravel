<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData;
use Bunce\Laravel\Requests\Segments\CreateSegment;
use Bunce\Laravel\Resources\Segments\Segment;

/**
 * Connector methods for the segments module: list segments and manage their members.
 */
trait ManagesSegments
{
    /**
     * Creates a segment.
     */
    public function createSegment(CreateSegmentData $data): Segment
    {
        $request = new CreateSegment($data->toArray());

        return $request->createDtoFromResponse($this->send($request));
    }
}
