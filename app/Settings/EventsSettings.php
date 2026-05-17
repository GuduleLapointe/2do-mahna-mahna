<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class EventsSettings extends Settings
{
    public string $base_events = "";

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
            "base_events" => "events",
        ];
    }
}
