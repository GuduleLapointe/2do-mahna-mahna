<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class EconomySettings extends Settings
{
    public string $base_economy = "";

    public static function group(): string
    {
        return "economy";
    }

    /**
     * @return array<string,mixed>
     */
    public static function defaults(): array
    {
        return [
            "base_economy" => "economy",
        ];
    }
}
