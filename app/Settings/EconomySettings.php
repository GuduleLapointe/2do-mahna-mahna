<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class EconomySettings extends Settings
{
    public string $url_prefix = "";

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
            "url_prefix" => "economy",
        ];
    }
}
