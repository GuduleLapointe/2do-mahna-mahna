<?php

// use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LegacyAPIController;

$prefix_helpers = settings("helpers.url_prefix", "helpers");
$prefix_economy = settings("economy.url_prefix", "economy");
$prefix_events = settings("events.url_prefix", "events");

Route::get("/api/user", function (Request $request) {
    return $request->user();
})->middleware("auth:sanctum");

// General status route
Route::get("/status", function () {
    return response()->json(["status" => "OK"]);
});

/**
 * v3 API (current)
 */
Route::prefix("api/v3")->group(function () {
    // Route de statut pour le groupe v3
    Route::get("/status", function () {
        return response()->json(["status" => "OK", "group" => "v3"]);
    });
    // API v3 Events
    Route::get("/events", [LegacyAPIController::class, "events"])->name(
        "api.v3.events",
    );

    Route::get("/events/lsl", [LegacyAPIController::class, "eventsLsl"])->name(
        "api.v3.events.lsl",
    );

    Route::get("/events/json", [
        LegacyAPIController::class,
        "eventsJson",
    ])->name("api.v3.events.json");

    Route::get("/events/board.png", [
        LegacyAPIController::class,
        "eventsBoard",
    ])->name("api.v3.events.board");
});

/**
 * v2 API (legacy)
 */
Route::prefix("api/v2")->group(function () {
    Route::get("/status", function () {
        return response()->json(["status" => "OK"]);
    });

    Route::get("/events", [LegacyAPIController::class, "legacyEvents"])->name(
        "api.v2.events",
    );
});

// Legacy v2 helpers routing
Route::prefix($prefix_helpers)->group(function () {
    // lib/opensim-helpers/status.php
    Route::get("/status", function () {
        return response()->json(["status" => "OK"]);
    });

    // lib/opensim-helpers/eventsparser.php
    Route::get(
        "/" . settings("helpers.eventsparser", "eventsparser.php"),
        function () {
            return response("Not implemented", 501);
        },
    );
    // lib/opensim-helpers/guide.php
    Route::get("/" . settings("helpers.guide", "guide.php"), function () {
        return response("Not implemented", 501);
    });
    // lib/opensim-helpers/offline.php
    Route::get("/" . settings("helpers.offline", "offline.php"), function () {
        return response("Not implemented", 501);
    });
    // lib/opensim-helpers/query.php
    Route::get("/" . settings("helpers.query", "query.php"), function () {
        return response("Not implemented", 501);
    });
    // lib/opensim-helpers/register.php
    Route::get("/" . settings("helpers.register", "register.php"), function () {
        return response("Not implemented", 501);
    });
    // lib/opensim-helpers/textgen.php
    Route::get("/" . settings("helpers.textgen", "textgen.php"), function () {
        return response("Not implemented", 501);
    });
});

// Legacy v2 currency routing
Route::prefix($prefix_economy)->group(function () {
    Route::get("/status", function () {
        // Should include lib/opensim-helpers/status.php
        return response()->json(["status" => "OK"]);
    });

    // lib/opensim-helpers/currency.php (endpoint basename hardcoded in viewer)
    Route::get("/currency.php", function () {
        return response("Not implemented", 501);
    });
    // lib/opensim-helpers/landtool.php (endpoint basename hardcoded in viewer)
    Route::get("/landtool.php", function () {
        return response("Not implemented", 501);
    });
});

// Events routing
Route::prefix($prefix_events)->group(function () {
    Route::get("/status", function () {
        return response()->json(["status" => "OK"]);
    });

    // Legacy helper routes
    Route::get("/events.lsl2", [
        LegacyAPIController::class,
        "legacyEvents",
    ])->name("events.lsl2");

    Route::get("/events.lsl3", [
        LegacyAPIController::class,
        "legacyEvents",
    ])->name("events.lsl3");

    // Fallback
    Route::get("/events.php", [
        LegacyAPIController::class,
        "fallbackEvents",
    ])->name("events.php");

    // EOL API v1
    Route::get("/events.lsl", [LegacyAPIController::class, "eolEvents"])->name(
        "events.lsl",
    );
});

/**
 * Scrup API
 */
Route::prefix("api/v3/scrup")->group(function () {
    Route::get("/status", function () {
        return response()->json(["status" => "OK"]);
    });

    Route::get("/get-version", [
        LegacyAPIController::class,
        "scrupGetVersion",
    ])->name("api.v3.scrup.version");

    Route::post("/register/server", [
        LegacyAPIController::class,
        "scrupRegisterServer",
    ])->name("api.v3.scrup.register.server");

    Route::post("/register/script", [
        LegacyAPIController::class,
        "scrupRegisterScript",
    ])->name("api.v3.scrup.register.script");

    Route::post("/register/client", [
        LegacyAPIController::class,
        "scrupRegisterClient",
    ])->name("api.v3.scrup.register.client");
});
