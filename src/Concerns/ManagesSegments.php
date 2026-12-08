<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData;
use Bunce\Laravel\DataTransferObjects\Segments\UpdateSegmentData;
use Bunce\Laravel\Requests\Segments\AddAllSegmentCustomers;
use Bunce\Laravel\Requests\Segments\AddSegmentCustomers;
use Bunce\Laravel\Requests\Segments\CreateSegment;
use Bunce\Laravel\Requests\Segments\GetSegment;
use Bunce\Laravel\Requests\Segments\GetSegments;
use Bunce\Laravel\Requests\Segments\RemoveSegmentCustomers;
use Bunce\Laravel\Requests\Segments\UpdateSegment;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Responses\BunceApiResponse;
use Illuminate\Support\Collection;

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

    /**
     * Adds customers to a segment. A customer that does not exist yet is created, and one that exists is updated.
     *
     * @param  Collection<int, CustomerData>  $customers
     */
    public function addSegmentCustomers(string $segmentId, Collection $customers): bool
    {
        $response = $this->send(new AddSegmentCustomers(
            $segmentId,
            array_values($customers->map(fn (CustomerData $customer): array => $customer->toArray())->all()),
        ));

        return $response instanceof BunceApiResponse && $response->success();
    }

    /**
     * Adds every customer to a segment.
     */
    public function addAllSegmentCustomers(string $segmentId): bool
    {
        $response = $this->send(new AddAllSegmentCustomers($segmentId));

        return $response instanceof BunceApiResponse && $response->success();
    }

    /**
     * Removes customers from a segment.
     *
     * @param  list<string>  $customers  customer IDs or emails
     */
    public function removeSegmentCustomers(string $segmentId, array $customers): bool
    {
        $response = $this->send(new RemoveSegmentCustomers($segmentId, $customers));

        return $response instanceof BunceApiResponse && $response->success();
    }
}
