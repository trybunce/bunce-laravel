<?php

declare(strict_types=1);

namespace Bunce\Laravel\Actions;

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads the rows of an Eloquent model in chunks and creates a Bunce customer for each one.
 */
class ImportCustomersAction
{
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
    ): ImportCustomersResult {
        $imported = 0;

        $model::query()->chunkById($chunkSize, function (Collection $rows) use (&$imported, $emailColumn, $nameColumn, $phoneColumn): void {
            $customers = [];

            foreach ($rows as $row) {
                $customers[] = $this->customerFrom($row, $emailColumn, $nameColumn, $phoneColumn);
            }

            $this->connector->bulkCreateCustomers(collect($customers));
            $imported += count($customers);
        });

        return new ImportCustomersResult(imported: $imported);
    }

    private function customerFrom(Model $row, string $emailColumn, string $nameColumn, string $phoneColumn): CreateCustomerData
    {
        $name = $this->text($row->getAttribute($nameColumn));
        [$firstName, $lastName] = explode(' ', $name, 2) + ['', ''];

        return new CreateCustomerData(
            firstName: $firstName,
            lastName: $lastName,
            phoneNo: $this->text($row->getAttribute($phoneColumn)),
            email: $this->text($row->getAttribute($emailColumn)),
        );
    }

    private function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
