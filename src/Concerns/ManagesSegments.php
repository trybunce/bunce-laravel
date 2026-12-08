<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData;
use Bunce\Laravel\DataTransferObjects\Segments\UpdateSegmentData;
use Bunce\Laravel\Requests\Segments\CreateSegment;
use Bunce\Laravel\Requests\Segments\GetSegment;
use Bunce\Laravel\Requests\Segments\GetSegments;
use Bunce\Laravel\Requests\Segments\UpdateSegment;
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

    /**
     * Lists segments. The list is page-based and has no cursor meta.
     *
     * @return list<Segment>
     */
    public function getSegments(?int $page = null, ?int $perPage = null): array
    {
        $request = new GetSegments($page, $perPage);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets a segment by its ID.
     */
    public function getSegment(string $segmentId): Segment
    {
        $request = new GetSegment($segmentId);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Updates the name or the description of a segment. Fields that are null stay unchanged.
     */
    public function updateSegment(string $segmentId, UpdateSegmentData $data): Segment
    {
        $request = new UpdateSegment($segmentId, $data->toArray());

        return $request->createDtoFromResponse($this->send($request));
    }
}
