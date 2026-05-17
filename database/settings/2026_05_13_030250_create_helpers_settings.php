<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;
use App\Settings\HelpersSettings;
use App\Settings\EconomySettings;
use App\Settings\EventsSettings;

return new class extends SettingsMigration {
    public function up(): void
    {
        $defaults = HelpersSettings::defaults();
        $this->migrator->add("helpers.base_helpers", $defaults["base_helpers"]);
    }
};
