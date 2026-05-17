<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use App\Settings\DatabaseSettings;

return new class extends SettingsMigration {
    public function up(): void
    {
        // $default_connection = config("database.default") ?: "sqlite";
        // $defaults = DatabaseSettings::defaults()[$default_connection] ?? [];
        $defaults = DatabaseSettings::defaults();

        $this->migrator->add("database.robust", $defaults["robust"]);
        $this->migrator->add("database.profiles", $defaults["profiles"]);
        $this->migrator->add("database.assets", $defaults["assets"]);

        $this->migrator->add("database.opensim", $defaults["opensim"]);
        $this->migrator->add("database.estate", $defaults["estate"]);
        $this->migrator->add("database.offline", $defaults["offline"]);
        $this->migrator->add("database.currency", $defaults["currency"]);
        $this->migrator->add("database.gloebit", $defaults["gloebit"]);

        $this->migrator->add("database.search", $defaults["search"]);
        $this->migrator->add("database.events", $defaults["events"]);
    }
};
