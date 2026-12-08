<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A model for the import tests. Testbench runs on an in-memory sqlite database, so each test creates the table.
 */
class ImportableUser extends Model
{
    protected $table = 'importable_users';

    public $timestamps = false;

    protected $guarded = [];

    public static function createTable(): void
    {
        Schema::create('importable_users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('external_id')->nullable();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public static function seed(array $rows): void
    {
        foreach ($rows as $row) {
            self::query()->create($row);
        }
    }
}
