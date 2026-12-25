<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseConfigCheckTest extends TestCase
{
    public function test_phpunit_uses_in_memory_sqlite(): void
    {
        $this->assertSame('sqlite', config('database.default'));

        $this->assertSame(
            ':memory:',
            config('database.connections.sqlite.database')
        );

        $this->assertSame('sqlite', DB::connection()->getDriverName());
    }
}
