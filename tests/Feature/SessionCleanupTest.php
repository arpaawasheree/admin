<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('scheduler cleanup removes only expired anonymous database sessions', function () {
    config(['session.driver' => 'database', 'session.lifetime' => 120]);
    $authenticatedUserId = 987654;
    $expired = now()->subMinutes(121)->timestamp;
    $fresh = now()->timestamp;

    DB::table('sessions')->insert([
        ['id' => str_repeat('a', 40), 'user_id' => null, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => $expired],
        ['id' => str_repeat('b', 40), 'user_id' => null, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => $fresh],
        ['id' => str_repeat('c', 40), 'user_id' => $authenticatedUserId, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => $expired],
    ]);

    $this->artisan('sessions:prune-anonymous')->assertSuccessful();

    expect(DB::table('sessions')->where('id', str_repeat('a', 40))->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', str_repeat('b', 40))->exists())->toBeTrue()
        ->and(DB::table('sessions')->where('id', str_repeat('c', 40))->exists())->toBeTrue();
});
