<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Event;

Route::post('events', function (Request $request) {
    $data = $request->validate([
        'type' => 'required|string',
        'payload' => 'required|array',
    ]);

    Event::create($data);

    return response()->json([], 202);
});
