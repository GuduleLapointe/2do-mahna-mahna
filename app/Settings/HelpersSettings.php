<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class HelpersSettings extends Settings
{
    public string $destination_guide = "";
    public string $register = "";
    public string $robust_search_url = "";
    public string $search_url = "";
    public string $url_prefix = "";

    public static function group(): string
    {
        return "helpers";
    }

    /**
     * @return array<string,mixed>
     */
    public static function defaults(): array
    {
        return [
            "destination_guide" => "/guide",
            "register" => "register.php",
            "robust_search_url" => "/search",
            "search_url" => "query.php",
            "url_prefix" => "helpers",
        ];
    }
}
