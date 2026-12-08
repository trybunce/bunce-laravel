<?php

declare(strict_types=1);

namespace Bunce\Laravel\Responses;

use JsonException;
use Saloon\Http\Response;

/**
 * A response that understands the Bunce envelope: {"success": bool, "message": string, "data": ...}.
 */
class BunceApiResponse extends Response
{
    /**
     * @var array<mixed>|null
     */
    private ?array $envelope = null;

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
}
