<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use App\Settings\EconomySettings;
use App\Settings\EventsSettings;

return new class extends SettingsMigration {
    public function up(): void
    {
        $defaults = EconomySettings::defaults();
        $this->migrator->add("economy.base_economy", $defaults["base_economy"]);

        $defaults = EventsSettings::defaults();
        $this->migrator->add("events.base_events", $defaults["base_events"]);
    }
};
