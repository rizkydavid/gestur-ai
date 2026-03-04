<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\File;
use Illuminate\Http\Request;

/* ================= VIEW ================= */

Route::view('/komunikasi', 'komunikasi');
Route::view('/gesture', 'gesture');

Route::get('/', function () {
    return view('welcome');
});


/* ================= GET GESTURES ================= */
Route::get('/gestures', function () {

    $path = base_path('ai-engine/gestures.json');

    if (!File::exists($path)) {
        return response()->json([]);
    }

    return response()->json(
        json_decode(File::get($path), true)
    );
});


/* ================= ADD GESTURE ================= */
Route::post('/add-gesture', function (Request $request) {

    if (!$request->name || !$request->pattern) {
        return response()->json(['status' => 'Invalid Data'], 400);
    }

    $path = base_path('ai-engine/gestures.json');

    if (!File::exists($path)) {
        File::put($path, json_encode([], JSON_PRETTY_PRINT));
    }

    $gestures = json_decode(File::get($path), true);

    $gestures[] = [
        "name" => $request->name,
        "text" => $request->text,
        "pattern" => $request->pattern,
        "active" => true
    ];

    File::put($path, json_encode($gestures, JSON_PRETTY_PRINT));

    return response()->json(['status' => 'Gesture Added']);
});

/* ================= UPDATE GESTURE ================= */
Route::post('/update-gesture', function (Request $request) {

    $path = base_path('ai-engine/gestures.json');

    if (!File::exists($path)) {
        return response()->json(['status' => 'File Not Found']);
    }

    $gestures = json_decode(File::get($path), true);

    foreach ($gestures as &$g) {
        if ($g['name'] == $request->name) {

            if ($request->has('text')) {
                $g['text'] = $request->text;
            }

            if ($request->has('active')) {
                $g['active'] = filter_var($request->active, FILTER_VALIDATE_BOOLEAN);
            }
        }
    }

    File::put($path, json_encode($gestures, JSON_PRETTY_PRINT));

    return response()->json(['status' => 'Gesture Updated']);
});

/* ================= DELETE GESTURE ================= */
Route::post('/delete-gesture', function (Illuminate\Http\Request $request) {

    $path = base_path('ai-engine/gestures.json');

    if (!File::exists($path)) {
        return response()->json(['status' => 'File Not Found']);
    }

    $gestures = json_decode(File::get($path), true);

    $gestures = array_values(array_filter($gestures, function ($g) use ($request) {
        return $g['name'] !== $request->name;
    }));

    File::put($path, json_encode($gestures, JSON_PRETTY_PRINT));

    return response()->json(['status' => 'Gesture Deleted']);
});