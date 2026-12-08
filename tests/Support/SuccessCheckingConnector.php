<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

use Bunce\Laravel\BunceConnector;
use Saloon\Http\Request;

/**
 * Exposes the protected sendForSuccess() of the connector to the tests.
 */
class SuccessCheckingConnector extends BunceConnector
{
    public function check(Request $request): bool
    {
        return $this->sendForSuccess($request);
    }
}
