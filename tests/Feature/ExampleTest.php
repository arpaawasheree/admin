<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('the application returns a successful response', function () {
    Storage::fake('public');
    $response = $this->get('/');

    $response->assertStatus(200);
});
