<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Broadcasts;

use Bunce\Laravel\Enums\ScheduleType;

/**
 * The fields every broadcast channel shares. A channel's data class holds one of these next to its own fields.
 */
class BroadcastData
{
    /**
     * @param  bool|null  $allCustomers  send to every customer; the API requires recipients when this is not true
     * @param  string|null  $scheduleDate  when to send, required by the API when the schedule type is send-later
     * @param  string  $timezone  the timezone of the schedule date
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $message,
        public readonly ScheduleType $scheduleType,
        public readonly ?bool $allCustomers = null,
        public readonly ?BroadcastRecipientsData $recipients = null,
        public readonly ?string $scheduleDate = null,
        public readonly string $timezone = 'UTC',
    ) {}

    /**
     * The fields that are null are left out.
     *
     * @return array{subject: string, message: string, all_customers?: bool, recipients?: array<string, mixed>, schedule_type: string, schedule_date?: array{schedule_date: string, timezone: string}}
     */
    public function toArray(): array
    {
        $fields = ['subject' => $this->subject, 'message' => $this->message];

        if ($this->allCustomers !== null) {
            $fields['all_customers'] = $this->allCustomers;
        }

        if ($this->recipients !== null) {
            $fields['recipients'] = $this->recipients->toArray();
        }

        $fields['schedule_type'] = $this->scheduleType->value;

        if ($this->scheduleDate !== null) {
            $fields['schedule_date'] = ['schedule_date' => $this->scheduleDate, 'timezone' => $this->timezone];
        }

        return $fields;
    }
}
