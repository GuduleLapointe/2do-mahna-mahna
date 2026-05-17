<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use App\Settings\EconomySettings;
use App\Settings\EventsSettings;

return new class extends SettingsMigration {
    public function up(): void
    {
        $defaults = EconomySettings::defaults();
        $this->migrator->add("economy.url_prefix", $defaults["url_prefix"]);

        $defaults = EventsSettings::defaults();
        $this->migrator->add("events.url_prefix", $defaults["url_prefix"]);
    }
};
