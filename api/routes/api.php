<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Event;

Route::post('events', function (Request $request) {
    $data = $request->validate([
        'endpoint_id' => 'required|integer|exists:endpoints,id',
        'type' => 'required|string',
        'payload' => 'required|array',
    ]);

    Event::create($data);

    return response()->json([], 202);
});
