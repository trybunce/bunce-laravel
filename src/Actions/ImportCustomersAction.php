<?php

declare(strict_types=1);

namespace Bunce\Laravel\Actions;

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads the rows of an Eloquent model in chunks and creates a Bunce customer for each one.
 */
class ImportCustomersAction
{
    /**
     * The result keeps this many skip reasons and this many error messages. The counts stay exact, so a big import
     * does not fill the memory with messages.
     */
    public const MAX_MESSAGES = 100;

    public function __construct(
        private readonly BunceConnector $connector,
    ) {}

    /**
     * @param  class-string<Model>  $model
     */
    public function execute(
        string $model,
        int $chunkSize = 500,
        string $emailColumn = 'email',
        string $nameColumn = 'name',
        string $phoneColumn = 'phone',
        ?string $idColumn = null,
    ): ImportCustomersResult {
        $imported = 0;
        $skipped = 0;
        $skipReasons = [];
        $failed = 0;
        $errors = [];
        $stoppedBy = null;

        $model::query()->chunkById($chunkSize, function (Collection $rows) use (&$imported, &$skipped, &$skipReasons, &$failed, &$errors, &$stoppedBy, $emailColumn, $nameColumn, $phoneColumn, $idColumn): bool {
            $customers = [];

            foreach ($rows as $row) {
                $customer = $this->customerFrom($row, $emailColumn, $nameColumn, $phoneColumn, $idColumn);

                if (is_string($customer)) {
                    $skipped++;

                    if (count($skipReasons) < self::MAX_MESSAGES) {
                        $skipReasons[] = $customer;
                    }

                    continue;
                }

                $customers[] = $customer;
            }

            if ($customers === []) {
                return true;
            }

            try {
                $this->connector->bulkCreateCustomers(collect($customers));
            } catch (BunceValidationException $exception) {
                // A list of errors names the rows that failed, and Bunce saved the others. Without such a list there is
                // no way to tell which rows were saved, so the whole chunk counts as failed.
                $messages = $this->describe($exception);
                $errorList = $exception->getErrors();
                $chunkFailed = $errorList !== [] && array_is_list($errorList)
                    ? min(count($errorList), count($customers))
                    : count($customers);
                $failed += $chunkFailed;
                $imported += count($customers) - $chunkFailed;
                array_push($errors, ...array_slice($messages, 0, max(0, self::MAX_MESSAGES - count($errors))));

                return true;
            } catch (BunceException $exception) {
                // Any other error (authentication, rate limit, server, network) would hit every later chunk too.
                $stoppedBy = $exception->getMessage();

                return false;
            }

            $imported += count($customers);

            return true;
        });

        return new ImportCustomersResult(imported: $imported, failed: $failed, skipped: $skipped, errors: $errors, skipReasons: $skipReasons, stoppedBy: $stoppedBy);
    }

    /**
     * The customer for a row, or the reason why the row is skipped.
     */
    private function customerFrom(Model $row, string $emailColumn, string $nameColumn, string $phoneColumn, ?string $idColumn): CreateCustomerData|string
    {
        $name = $this->text($row->getAttribute($nameColumn));
        $phone = $this->text($row->getAttribute($phoneColumn));

        if ($name === '') {
            return sprintf('Row %s: the name is empty.', $this->label($row));
        }

        $parts = preg_split('/\s+/', $name, 2);

        if ($parts === false || count($parts) < 2) {
            return sprintf('Row %s: the name needs a first and a last name.', $this->label($row));
        }

        [$firstName, $lastName] = $parts;

        if ($phone === '') {
            return sprintf('Row %s: the phone number is empty.', $this->label($row));
        }

        $email = $this->text($row->getAttribute($emailColumn));
        $customerId = $idColumn === null ? '' : $this->text($row->getAttribute($idColumn));

        if ($email === '' && $customerId === '') {
            return sprintf('Row %s: the row has neither an email nor a customer ID.', $this->label($row));
        }

        return new CreateCustomerData(
            firstName: $firstName,
            lastName: $lastName,
            phoneNo: $phone,
            customerId: $customerId === '' ? null : $customerId,
            email: $email === '' ? null : $email,
        );
    }

    /**
     * One message for each error of a rejected batch, or the message of the exception when it names none.
     *
     * @return list<string>
     */
    private function describe(BunceValidationException $exception): array
    {
        $messages = [];

        foreach ($exception->getErrors() as $field => $error) {
            $text = is_string($error) ? $error : (json_encode($error) ?: 'Invalid.');
            $messages[] = is_string($field) ? $field.': '.$text : $text;
        }

        return $messages === [] ? [$exception->getMessage()] : $messages;
    }

    private function label(Model $row): string
    {
        $key = $row->getKey();

        return is_scalar($key) ? (string) $key : '?';
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
