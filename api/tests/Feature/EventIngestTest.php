<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Endpoint;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->endpoint = Endpoint::create(['url' => 'https://shop.example.com/hooks']);
});

it('rejects an event without a type', function () {
    $payload = ['order_id' => 42, 'amount' => 1000];
    $response = $this->postJson('/api/events', ['endpoint_id' => $this->endpoint->id, 'payload' => $payload]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('type');
    $this->assertDatabaseCount('events', 0);
});

it('rejects an event without a payload', function () {
    $response = $this->postJson('/api/events', ['endpoint_id' => $this->endpoint->id, 'type' => 'payment.succeeded']);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('payload');
    $this->assertDatabaseCount('events', 0);
});

it('stores an event for an endpoint', function () {
    $payload = ['order_id' => 42, 'amount' => 1000];

    $response = $this->postJson('/api/events', ['endpoint_id' => $this->endpoint->id, 'type' => 'payment.succeeded', 'payload' => $payload]);

    $response->assertStatus(202);
    $this->assertDatabaseHas('events', [
        'endpoint_id' => $this->endpoint->id,
        'type' => 'payment.succeeded',
        'payload->order_id' => 42,
        'payload->amount' => 1000,
        'status' => 'pending',
    ]);
});
