<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastPushNotificationData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastSmsData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastWhatsappData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcast;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcastLogs;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcasts;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastEmail;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastPushNotification;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastSms;
use Bunce\Laravel\Requests\Broadcasts\SendBroadcastWhatsapp;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLog;
use Bunce\Laravel\Resources\CursorPage;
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

    /**
     * Sends an SMS broadcast. Returns true when the API reports success.
     */
    public function sendBroadcastSms(BroadcastSmsData $data): bool
    {
        return $this->sendBroadcastRequest(new SendBroadcastSms($data));
    }

    /**
     * Sends a push notification broadcast. Returns true when the API reports success.
     */
    public function sendBroadcastPushNotification(BroadcastPushNotificationData $data): bool
    {
        return $this->sendBroadcastRequest(new SendBroadcastPushNotification($data));
    }

    /**
     * Sends a WhatsApp broadcast. Returns true when the API reports success.
     */
    public function sendBroadcastWhatsapp(BroadcastWhatsappData $data): bool
    {
        return $this->sendBroadcastRequest(new SendBroadcastWhatsapp($data));
    }

    /**
     * Lists broadcasts, one cursor page at a time.
     *
     * @return CursorPage<Broadcast>
     */
    public function getBroadcasts(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        $request = new GetBroadcasts($perPage, $cursor);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets one broadcast, with its links.
     *
     * @throws InvalidPathSegmentException when the broadcast ID is empty or unsafe in a URL path
     */
    public function getBroadcast(string $broadcastId): Broadcast
    {
        $request = new GetBroadcast($broadcastId);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets the delivery and engagement logs of broadcasts, newest first, one cursor page at a time.
     *
     * @return CursorPage<BroadcastLog>
     */
    public function getBroadcastLogs(?GetBroadcastLogsData $query = null): CursorPage
    {
        $request = new GetBroadcastLogs($query);

        return $request->createDtoFromResponse($this->send($request));
    }

    private function sendBroadcastRequest(Request $request): bool
    {
        $response = $this->send($request);

        return $response instanceof BunceApiResponse && $response->success();
    }
}
