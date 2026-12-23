<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('uses an isolated sqlite in-memory database as the default test connection', function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');
    expect(DB::connection()->getDriverName())->toBe('sqlite');
});

it('keeps the pgsql connection configured independently from the sqlite test connection', function () {
    // .env configures pgsql for local runtime; tests must not rewrite it to sqlite :memory:.
    expect(config('database.connections.pgsql.driver'))->toBe('pgsql');
    expect(config('database.connections.pgsql.database'))->not->toBe(':memory:');
    expect(config('database.connections.pgsql.host'))->not->toBe('');
});
