<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

use App\Settings\HelpersSettings;

return new class extends SettingsMigration {
    public function up(): void
    {
        $defaults = HelpersSettings::defaults();
        $this->migrator->add(
            "helpers.destination_guide",
            $defaults["destination_guide"],
        );
        $this->migrator->add("helpers.register", $defaults["register"]);
        $this->migrator->add(
            "helpers.robust_search_url",
            $defaults["robust_search_url"],
        );
        $this->migrator->add("helpers.search_url", $defaults["search_url"]);
        // $this->migrator->add("helpers.url_prefix", $defaults["url_prefix"]);
    }
};
