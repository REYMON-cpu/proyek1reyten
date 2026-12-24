<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $db = DB::connection();

        $this->assertSame('sqlite', $db->getDriverName());
        $this->assertSame(':memory:', $db->getDatabaseName());

        $main = collect($db->select('PRAGMA database_list'))
            ->firstWhere('name', 'main');

        $this->assertNotNull($main);
        $this->assertSame('', $main->file);

        $this->assertSame(
            0,
            Artisan::call('migrate', [
                '--database' => 'sqlite',
                '--force' => true,
            ]),
            Artisan::output()
        );

        $this->withoutVite();

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('pemilik.beranda');
    }
}