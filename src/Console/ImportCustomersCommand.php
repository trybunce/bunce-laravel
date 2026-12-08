<?php

declare(strict_types=1);

namespace Bunce\Laravel\Console;

use Bunce\Laravel\Actions\ImportCustomersAction;
use Bunce\Laravel\BunceConnector;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class ImportCustomersCommand extends Command
{
    protected $signature = 'bunce:import-customers
        {--model=App\Models\User : The Eloquent model to read the customers from}
        {--chunk=500 : How many rows go into one request (1 to 500)}
        {--email-column=email : The column with the email}
        {--name-column=name : The column with the full name, split at the first space}
        {--phone-column=phone : The column with the phone number}
        {--id-column= : The column that becomes the customer ID (optional)}';

    protected $description = 'Import the rows of an Eloquent model as Bunce customers';

    public function handle(BunceConnector $connector): int
    {
        /** @var class-string<Model> $model */
        $model = $this->stringOption('model');

        $result = (new ImportCustomersAction($connector))->execute($model);

        $this->line('Imported: '.$result->imported);

        return self::SUCCESS;
    }

    private function stringOption(string $name): string
    {
        $value = $this->option($name);

        return is_string($value) ? trim($value) : '';
    }
}
