<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers\Concerns;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Http\Response;

/**
 * Narrows the response of createDtoFromResponse() to the Bunce envelope.
 */
trait ReadsBunceResponse
{
    protected function bunceResponse(Response $response): BunceApiResponse
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent through the BunceConnector.');
        }

        return $response;
    }
}
