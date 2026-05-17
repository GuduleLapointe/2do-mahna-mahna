<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class EventsSettings extends Settings
{
    public string $url_prefix = "";

    public static function group(): string
    {
        return "events";
    }

    /**
     * @return array<string,mixed>
     */
    public static function defaults(): array
    {
        return [
            "url_prefix" => "events",
        ];
    }
}
