<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastEmail;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Http\Request;

/**
 * Connector methods for the broadcasts module: create and manage broadcasts.
 */
trait ManagesBroadcasts
{
    /**
     * Sends an email broadcast. Returns true when the API reports success.
     */
    public function sendBroadcastEmail(BroadcastEmailData $data): bool
    {
        return $this->sendBroadcastRequest(new SendBroadcastEmail($data));
    }

    private function sendBroadcastRequest(Request $request): bool
    {
        $response = $this->send($request);

        return $response instanceof BunceApiResponse && $response->success();
    }
}
