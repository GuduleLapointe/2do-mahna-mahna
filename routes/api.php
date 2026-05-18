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

    // Not yet implemented
});

/**
 * v2 API (legacy)
 */
Route::prefix("api/v2")->group(function () {
    Route::get("/status", function () {
        return response()->json(["status" => "OK"]);
    });
});

// Legacy v2 helpers routing
Route::prefix($prefix_helpers)->group(function () {
    // lib/opensim-helpers/status.php
    Route::get("/status", function () {
        // This works with https://2do-mahna-mahna.test/helpers/status
        // return response()->json(["status" => "OK"]);

        // This does not work despites calling the same https://2do-mahna-mahna.test/helpers/status
        return app(LegacyAPIController::class)->include("status.php", "text");
    })->name("helpers.status");

    // DO NOT CHANGE THE OTHER ROUTES!!!
    // THEY ARE SUPPOSED TO RETURN 501 FOR NOW.
    // WE DON'T CARE UNTILL I AM HAPPY WITH STATUS.

    // lib/opensim-helpers/directory_info.php
    Route::get("/directory_info.php", function () {
        return response("Not implemented", 501);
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
    Route::get("/status", [LegacyAPIController::class, "helperStatus"])->name(
        "economy.status",
    );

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
});

/**
 * Scrup API
 */
Route::prefix("api/v3/scrup")->group(function () {
    Route::get("/status", function () {
        return response()->json(["status" => "OK"]);
    });
});
