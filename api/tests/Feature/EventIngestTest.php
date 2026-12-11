<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('stores an event and returns 202', function () {
    $payload = ['order_id' => 42, 'amount' => 1000];
    $response = $this->postJson('/api/events', ['type' => 'payment.succeeded', 'payload' => $payload]);

    $response->assertStatus(202);
    $this->assertDatabaseHas('events', [
        'type' => 'payment.succeeded',
        'payload->order_id' => 42,
        'payload->amount' => 1000,
        'status' => 'pending',
    ]);
});

it('rejects an event without a type', function () {
    $payload = ['order_id' => 42, 'amount' => 1000];
    $response = $this->postJson('/api/events', ['payload' => $payload]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('type');
    $this->assertDatabaseCount('events', 0);
});

it('rejects an event without a payload', function () {
    $response = $this->postJson('/api/events', ['type' => 'payment.succeeded']);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('payload');
    $this->assertDatabaseCount('events', 0);
});
