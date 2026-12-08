<?php

declare(strict_types=1);

namespace Bunce\Laravel\Console;

use Bunce\Laravel\Actions\ImportCustomersAction;
use Bunce\Laravel\BunceConnector;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use ReflectionClass;

class ImportCustomersCommand extends Command
{
    protected $signature = 'bunce:import-customers
        {--model=App\Models\User : The Eloquent model to read the customers from}
        {--chunk=500 : How many rows go into one request (1 to 500)}
        {--email-column=email : The column with the email}
        {--name-column=name : The column with the full name, split at the first space}
        {--phone-column=phone : The column with the phone number}
        {--id-column= : The column that becomes the customer ID (optional)}';

    /**
     * How many error messages and skip reasons the command prints.
     */
    private const MAX_LISTED = 10;

    protected $description = 'Import the rows of an Eloquent model as Bunce customers';

    public function handle(BunceConnector $connector): int
    {
        $model = $this->modelClass();

        if ($model === null) {
            return self::FAILURE;
        }

        $chunk = $this->chunkSize();

        if ($chunk === null) {
            return self::FAILURE;
        }

        $columns = [];

        foreach (['email', 'name', 'phone'] as $field) {
            $column = $this->stringOption($field.'-column');

            if ($column === '') {
                $this->components->error('The --'.$field.'-column option needs a column name.');

                return self::FAILURE;
            }

            $columns[$field] = $column;
        }

        $idColumn = $this->stringOption('id-column');

        $result = (new ImportCustomersAction($connector))->execute(
            $model,
            $chunk,
            emailColumn: $columns['email'],
            nameColumn: $columns['name'],
            phoneColumn: $columns['phone'],
            idColumn: $idColumn === '' ? null : $idColumn,
        );

        $this->line('Imported: '.$result->imported);
        $this->line('Failed: '.$result->failed);
        $this->line('Skipped: '.$result->skipped);

        foreach (array_slice($result->errors, 0, self::MAX_LISTED) as $error) {
            $this->components->error($error);
        }

        if (count($result->errors) > self::MAX_LISTED) {
            $this->components->error('...and '.(count($result->errors) - self::MAX_LISTED).' more error messages.');
        }

        foreach (array_slice($result->skipReasons, 0, self::MAX_LISTED) as $reason) {
            $this->components->warn($reason);
        }

        if ($result->skipped > self::MAX_LISTED) {
            $this->components->warn('...and '.($result->skipped - self::MAX_LISTED).' more skipped rows.');
        }

        if ($result->stoppedBy !== null) {
            $this->components->error('The import stopped: '.$result->stoppedBy);
        }

        return $result->hasFailures() ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return class-string<Model>|null
     */
    private function modelClass(): ?string
    {
        $name = ltrim($this->stringOption('model'), '\\');

        if (! class_exists($name)) {
            $this->components->error('The model '.$name.' does not exist.');

            return null;
        }

        if (! is_subclass_of($name, Model::class) || (new ReflectionClass($name))->isAbstract()) {
            $this->components->error($name.' is not an Eloquent model. Pass a class that extends '.Model::class.' with --model.');

            return null;
        }

        return $name;
    }

    private function chunkSize(): ?int
    {
        $chunk = $this->stringOption('chunk');

        if (preg_match('/^[0-9]{1,3}$/', $chunk) !== 1 || (int) $chunk < 1 || (int) $chunk > 500) {
            $this->components->error('The chunk size must be a whole number from 1 to 500.');

            return null;
        }

        return (int) $chunk;
    }

    private function stringOption(string $name): string
    {
        $value = $this->option($name);

        return is_string($value) ? trim($value) : '';
    }
}
