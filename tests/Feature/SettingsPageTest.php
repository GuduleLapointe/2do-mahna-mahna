<?php

namespace Tests\Feature;

/**
 * Pest tests for Settings page.
 */

use App\Filament\Pages\Settings;
use App\Models\User;
use App\Settings\DatabaseSettings;
use App\Settings\GeneralSettings;
use App\Settings\HelpersSettings;
use App\Settings\EconomySettings;
use App\Settings\EventsSettings;
use Livewire\Livewire;

beforeEach(function () {
    $user = User::factory()->create();
    $user->assignRole("administrator");
    expect($user->hasRole("administrator"))->toBeTrue();
    $this->actingAs($user);
});

describe("Settings page", function () {
    test("is accessible", function () {
        $url = Settings::getUrl();
        $this->get($url)->assertOk();
    });

    test("has sections", function () {
        $url = Settings::getUrl();
        $this->get($url)
            ->assertSee("Application")
            ->assertSee("Helpers")
            ->assertSee("Robust")
            ->assertSee("OpenSim");
        // ->assertSee("Search Engine");
    })->depends("is accessible");
});

describe("Settings update", function () {
    test("submit changes and persist", function () {
        // Submit the form
        Livewire::test(Settings::class)
            ->fillForm([
                "general.timezone" => "UTC",
                "helpers.url_prefix" => "new_helpers",
                "economy.url_prefix" => "new_economy", // TODO: adjust to update url_prefix in group economy
                "events.url_prefix" => "new_events", // TODO: adjust to update url_prefix in group events
                "database.search" => [
                    "type" => "mysql",
                    "host" => "localhost",
                    "port" => "3306",
                    "database" => "search_db",
                    "username" => "user",
                    "password" => "password",
                    "prefix" => "search_",
                ],
                "database.events" => [
                    "type" => "default",
                    "prefix" => "events_",
                ],
            ])
            ->call("save")
            ->assertHasNoFormErrors();

        // Verify data persisted - reset container to force fresh instances
        app()->forgetInstance(GeneralSettings::class);
        app()->forgetInstance(HelpersSettings::class);
        app()->forgetInstance(EconomySettings::class);
        app()->forgetInstance(EventsSettings::class);
        app()->forgetInstance(DatabaseSettings::class);

        $general = app(GeneralSettings::class);
        expect($general->timezone)->toBe("UTC");

        $helpers = app(HelpersSettings::class);
        expect($helpers->url_prefix)->toBe("new_helpers");

        $helpers = app(EconomySettings::class);
        expect($helpers->url_prefix)->toBe("new_economy");

        $helpers = app(EventsSettings::class);
        expect($helpers->url_prefix)->toBe("new_events");

        $database = app(DatabaseSettings::class);
        expect($database->search["type"])->toBe("mysql");
        expect($database->search["host"])->toBe("localhost");
    });

    // test("submit and persist url_prefix changes", function () {
    //     // Submit the form
    //     Livewire::test(Settings::class)
    //         ->fillForm([
    //             "timezone" => "UTC",
    //             "helpers.url_prefix" => "new_helpers",
    //             "economy.url_prefix" => "new_economy", // TODO: adjust to update url_prefix in group economy
    //             "events.url_prefix" => "new_events", // TODO: adjust to update url_prefix in group events
    //         ])
    //         ->call("save")
    //         ->assertHasNoFormErrors();

    //     app()->forgetInstance(HelpersSettings::class);
    //     app()->forgetInstance(EconomySettings::class);
    //     app()->forgetInstance(EventsSettings::class);

    //     $helpers = app(HelpersSettings::class);
    //     expect($helpers->url_prefix)->toBe("new_helpers");

    //     $helpers = app(EconomySettings::class);
    //     expect($helpers->url_prefix)->toBe("new_economy");

    //     $helpers = app(EventsSettings::class);
    //     expect($helpers->url_prefix)->toBe("new_events");
    // })->todo("url_prefix must be set according to section");
});
