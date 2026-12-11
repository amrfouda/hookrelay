<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Models\Event;

Route::post('events', function (Request $request) {
    Event::create([
        'type' => $request->input('type'),
        'payload' => $request->input('payload')]);

    return response()->json([], 202);
});
