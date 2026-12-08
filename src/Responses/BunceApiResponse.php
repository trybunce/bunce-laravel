<?php

declare(strict_types=1);

namespace Bunce\Laravel\Responses;

use Bunce\Laravel\Exceptions\BunceException;
use JsonException;
use Saloon\Http\Response;
use stdClass;

/**
 * A response that understands the Bunce envelope: {"success": bool, "message": string, "data": ...}.
 */
class BunceApiResponse extends Response
{
    /**
     * @var array<mixed>|null
     */
    private ?array $envelope = null;

    /**
     * Narrows a response to the Bunce envelope. Every response the BunceConnector sends is a BunceApiResponse.
     *
     * @throws BunceException when the response was sent through another connector
     */
    public static function from(Response $response): self
    {
        if (! $response instanceof self) {
            throw new BunceException('The response was not sent through the BunceConnector.');
        }

        return $response;
    }

    public function success(): bool
    {
        return ($this->envelope()['success'] ?? null) === true;
    }

    public function message(): ?string
    {
        $message = $this->envelope()['message'] ?? null;

        return is_string($message) ? $message : null;
    }

    /**
     * The `data` of the envelope: an object, a list, a boolean or null. Any other value reads as null.
     *
     * @return array<string, mixed>|list<mixed>|bool|null
     */
    public function data(): array|bool|null
    {
        $data = $this->envelope()['data'] ?? null;

        if (is_bool($data)) {
            return $data;
        }

        if (! is_array($data)) {
            return null;
        }

        return array_is_list($data) ? $data : $this->stringKeys($data);
    }

    /**
     * The `data` of the envelope as an object.
     *
     * An empty JSON object and an empty JSON list both decode to an empty array, so empty data passes as an object.
     *
     * @return array<string, mixed>
     *
     * @throws BunceException when the data is not an object
     */
    public function dataObject(): array
    {
        $data = $this->data();

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw new BunceException(sprintf('The Bunce API response data is not an object (HTTP %d).', $this->status()));
        }

        return $this->stringKeys($data);
    }

    /**
     * The `data` of the envelope as a list of objects. Missing or null data reads as an empty list.
     *
     * @return list<array<string, mixed>>
     *
     * @throws BunceException when the data is not a list of objects
     */
    public function dataList(): array
    {
        $data = $this->envelope()['data'] ?? null;

        if ($data === null || $data === []) {
            return [];
        }

        if (! is_array($data) || ! array_is_list($data)) {
            throw new BunceException(sprintf('The Bunce API response data is not a list of objects (HTTP %d).', $this->status()));
        }

        $items = [];

        foreach ($data as $item) {
            if (! is_array($item)) {
                throw new BunceException(sprintf('The Bunce API response data is not a list of objects (HTTP %d).', $this->status()));
            }

            $items[] = $this->stringKeys($item);
        }

        return $items;
    }

    /**
     * The top-level `meta` of the envelope (cursor pagination), or an empty array when it is missing or not an object.
     *
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        $meta = $this->envelope()['meta'] ?? null;

        return is_array($meta) && ! array_is_list($meta) ? $this->stringKeys($meta) : [];
    }

    /**
     * Whether the body is a JSON object. Every Bunce envelope is one; a proxy or gateway page is not.
     */
    public function isJsonObject(): bool
    {
        return json_decode($this->body()) instanceof stdClass;
    }

    /**
     * The decoded body, or an empty array when the body is empty or not a JSON object or list.
     *
     * @return array<mixed>
     */
    protected function envelope(): array
    {
        if ($this->envelope !== null) {
            return $this->envelope;
        }

        try {
            $decoded = json_decode($this->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $decoded = null;
        }

        return $this->envelope = is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<mixed>  $values
     * @return array<string, mixed>
     */
    private function stringKeys(array $values): array
    {
        $keyed = [];

        foreach ($values as $key => $value) {
            $keyed[(string) $key] = $value;
        }

        return $keyed;
    }
}
