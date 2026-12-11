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
