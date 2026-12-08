<?php

declare(strict_types=1);

namespace Bunce\Laravel\Facades;

use Bunce\Laravel\BunceConnector;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Bunce\Laravel\Resources\Customers\Customer createCustomer(\Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData $data)
 * @method static list<\Bunce\Laravel\Resources\Customers\Customer> bulkCreateCustomers(\Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData> $customers)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Customers\Customer> getCustomers(?\Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData $query = null)
 * @method static \Bunce\Laravel\Resources\Customers\Customer getCustomer(string $customerId)
 * @method static bool updateCustomer(string $customerId, \Bunce\Laravel\DataTransferObjects\Customers\UpdateCustomerData $data)
 * @method static list<\Bunce\Laravel\Resources\Customers\Customer> bulkUpdateCustomers(\Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData> $customers)
 * @method static list<\Bunce\Laravel\Resources\Customers\Device> createCustomerDevices(string $customerId, \Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Customers\DeviceData> $devices)
 * @method static list<\Bunce\Laravel\Resources\Customers\Device> getCustomerDevices(string $customerId)
 * @method static \Bunce\Laravel\Resources\Customers\Device updateCustomerDevice(string $customerId, \Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData $data)
 * @method static \Bunce\Laravel\Resources\Events\Event createEvent(\Bunce\Laravel\DataTransferObjects\Events\CreateEventData $data)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Events\Event> getEvents(?int $perPage = null, ?string $cursor = null)
 * @method static \Bunce\Laravel\Resources\Events\Event getEvent(string $eventId)
 * @method static bool triggerEvent(\Bunce\Laravel\DataTransferObjects\Events\TriggerEventData $data)
 * @method static bool deleteEvent(string $eventId)
 * @method static \Bunce\Laravel\Resources\Messaging\Template createTemplate(\Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData $data)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Messaging\Template> getTemplates(?int $perPage = null, ?string $cursor = null)
 * @method static \Bunce\Laravel\Resources\Messaging\Template getTemplate(string $templateId)
 * @method static bool sendEmail(\Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData $data)
 * @method static bool sendSms(\Bunce\Laravel\DataTransferObjects\Messaging\SendSmsData $data)
 * @method static bool sendPushNotification(\Bunce\Laravel\DataTransferObjects\Messaging\SendPushNotificationData $data)
 * @method static bool sendWhatsapp(\Bunce\Laravel\DataTransferObjects\Messaging\SendWhatsappData $data)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Messaging\Message> getMessages(?int $perPage = null, ?string $cursor = null)
 * @method static \Bunce\Laravel\Resources\Messaging\Message getMessage(string $messageId)
 * @method static \Bunce\Laravel\Resources\Segments\Segment createSegment(\Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData $data)
 * @method static list<\Bunce\Laravel\Resources\Segments\Segment> getSegments(?int $page = null, ?int $perPage = null)
 * @method static \Bunce\Laravel\Resources\Segments\Segment getSegment(string $segmentId)
 * @method static \Bunce\Laravel\Resources\Segments\Segment updateSegment(string $segmentId, \Bunce\Laravel\DataTransferObjects\Segments\UpdateSegmentData $data)
 * @method static bool addSegmentCustomers(string $segmentId, \Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Customers\CustomerData> $customers)
 * @method static bool addAllSegmentCustomers(string $segmentId)
 * @method static bool removeSegmentCustomers(string $segmentId, list<string> $customers)
 * @method static \Bunce\Laravel\Resources\Attributes\Attribute createAttribute(\Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData $data)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Attributes\Attribute> getAttributes(?int $perPage = null, ?string $cursor = null)
 * @method static \Bunce\Laravel\Resources\Attributes\Attribute updateAttribute(string $attributeId, \Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData $data)
 * @method static bool deleteAttribute(string $attributeId)
 * @method static \Bunce\Laravel\Resources\BulkResult setCustomerAttributeValues(\Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData> $values)
 * @method static bool sendBroadcastEmail(\Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData $data)
 * @method static bool sendBroadcastSms(\Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastSmsData $data)
 * @method static bool sendBroadcastPushNotification(\Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastPushNotificationData $data)
 * @method static bool sendBroadcastWhatsapp(\Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastWhatsappData $data)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Broadcasts\Broadcast> getBroadcasts(?int $perPage = null, ?string $cursor = null)
 * @method static \Bunce\Laravel\Resources\Broadcasts\Broadcast getBroadcast(string $broadcastId)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Broadcasts\BroadcastLog> getBroadcastLogs(?\Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData $query = null)
 * @method static \Saloon\Http\Response send(\Saloon\Http\Request $request, ?\Saloon\Http\Faking\MockClient $mockClient = null, ?callable $handleRetry = null)
 *
 * @see BunceConnector
 */
class Bunce extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'bunce';
    }
}
