<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

use Illuminate\Support\Facades\Log;

class DatabaseSettings extends Settings
{
    // Search/Events, independant from grid, for both grid and multi-grid services
    public array $search = [];
    public array $events = [];

    // Specific to one single grid or standalone OpenSim server.
    public array $robust = [];
    public array $assets = [];
    public array $estate = [];
    public array $opensim = [];
    public array $offline = [];
    public array $currency = [];
    public array $gloebit = [];
    // public array $trace = [];

    public static function group(): string
    {
        return "database";
    }

    /**
     * @return array<string,mixed>
     */
    public static function defaults(): array
    {
        // Use Laravel config as default, it already contains proper formats for
        // sqlite, mysql and pgsql

        $app_default = config("database.default", "sqlite");

        $defaults = [
            "type" => "default",
            "sqlite" => [
                "driver" => "sqlite",
                // "url" => env("DB_URL"),
                "database" => env(
                    "DB_DATABASE",
                    database_path("database.sqlite"),
                ),
                "prefix" => "",
                // "foreign_key_constraints" => env("DB_FOREIGN_KEYS", true),
                // "busy_timeout" => null,
                // "journal_mode" => null,
                // "synchronous" => null,
                // "transaction_mode" => "DEFERRED",
            ],

            "mysql" => [
                "driver" => "mysql",
                // "url" => env("DB_URL"),
                "host" => env("DB_HOST", "localhost"),
                "port" => env("DB_PORT", "3306"),
                "database" => env("DB_DATABASE", "opensim"),
                "username" => env("DB_USERNAME", "opensim"),
                "password" => env("DB_PASSWORD", ""),
                // "unix_socket" => env("DB_SOCKET", ""),
                // "charset" => env("DB_CHARSET", "utf8mb4"),
                // "collation" => env("DB_COLLATION", "utf8mb4_unicode_ci"),
                "prefix" => "",
                // "prefix_indexes" => true,
                // "strict" => true,
                // "engine" => null,
                // "options" => extension_loaded("pdo_mysql")
                //     ? array_filter([
                //         PHP_VERSION_ID >= 80500
                //             ? Mysql::ATTR_SSL_CA
                //             : PDO::MYSQL_ATTR_SSL_CA => env("MYSQL_ATTR_SSL_CA"),
                //     ])
                //     : [],
            ],

            "pgsql" => [
                "driver" => "pgsql",
                // "url" => env("DB_URL"),
                "host" => env("DB_HOST", "localhost"),
                "port" => env("DB_PORT", "5432"),
                "database" => env("DB_DATABASE", "opensim"),
                "username" => env("DB_USERNAME", "opensim"),
                "password" => env("DB_PASSWORD", ""),
                // "charset" => env("DB_CHARSET", "utf8"),
                "prefix" => "",
                // "prefix_indexes" => true,
                // "search_path" => "public",
                // "sslmode" => env("DB_SSLMODE", "prefer"),
            ],
        ];

        // Main databases
        $defaults["robust"] = array_merge($defaults["mysql"], [
            "type" => "mysql",
            "database" => "opensim",
        ]);
        $defaults["opensim"] = array_merge($defaults["robust"], [
            "type" => "robust",
            "database" => "opensim",
        ]);
        $defaults["search"] = array_merge($defaults["mysql"], [
            "database" => "ossearch",
            "type" => "default",
            // "prefix" => "ossearch_",
        ]);

        // Secondary databases (usually using one of the main database)
        foreach (
            [
                // Helpers only
                "events" => "search",
                // Robust
                "profiles" => "robust",
                "offline" => "robust",
                "assets" => "robust",
                "moneyserver" => "robust",
                // OpenSim
                "estate" => "opensim",
                "currency" => "opensim",
                "gloebit" => "opensim",
            ]
            as $db => $type
        ) {
            $driver = $defaults[$type]["driver"] ?? $type;
            $defaults[$db] = array_merge(
                $defaults[$type] ?: $defaults[$driver] ?? [],
                ["type" => $type],
            );
        }

        return $defaults;
    }

    /**
     * Convert requested type into actual database config.
     *
     * E.g.
     *  - default => returns Laravel storage
     *  - robust => returns configured/default robust storage (defaults to mysql)
     *  - opensim => returns configured/default opensim storage (fallback to robust)
     */
    public static function getConfig($type = "default"): array
    {
        $requested = $type;
        $type = $type ?: "default";
        // Log::debug("Looking for $type (requested $requested)");

        $default_driver = config("database.default") ?? "sqlite";
        // Return config as is if a standard db type is requested
        // Fetch from settings and fallback to Laravel connections
        switch ($type) {
            case "robust":
            case "assets":
            case "profiles":
                Log::debug("$requested/$type for robust");
                // Robust only supports MySQL (recommended) or PostgreSQL
                $config =
                    settings("database.$type") ?:
                    settings("database.robust") ?:
                    settings("database.mysql") ?:
                    self::defaults()["robust"] ?:
                    self::defaults()["mysql"] ?:
                    config("database.connections.mysql");
                if (!in_array($config["driver"] ?? "", ["mysql", "pgsql"])) {
                    $config = config("database.connections.mysql");
                }
                return $config;

            // OpenSim allows MySQL (recommended), PostgreSQL or SQLite
            case "opensim":
            case "estate":
            case "offline":
            case "currency":
            case "gloebit":
                Log::debug("$requested/$type for opensim");
                $config =
                    settings("database.$type") ?:
                    settings("database.opensim") ?:
                    settings("database.mysql") ?:
                    self::defaults()["opensim"] ?:
                    self::defaults()["mysql"] ?:
                    config("database.connections.mysql");
                if (
                    !in_array($config["driver"] ?? "", [
                        "mysql",
                        "pgsql",
                        "sqlite",
                    ])
                ) {
                    $config =
                        settings("database.mysql") ?:
                        self::defaults()["mysql"] ?:
                        config("database.connections.mysql");
                }
                return $config;

            // Other formats should be fine for web-only helpers as long as they
            // are supported by both Laravel and PDO but we stick to OpenSim
            // limitations.
            case "search":
            case "events":
                Log::debug("$requested/$type for search");
                $config =
                    settings("database.$type") ?:
                    settings("database.search") ?:
                    settings("database.opensim") ?:
                    settings("database.mysql") ?:
                    self::defaults()["search"] ?:
                    self::defaults()["opensim"] ?:
                    self::defaults()["mysql"] ?:
                    config("database.connections.mysql");
                if (
                    !in_array($config["driver"] ?? "", [
                        "mysql",
                        "pgsql",
                        "sqlite",
                    ])
                ) {
                    $config = array_merge(
                        settings("database.mysql") ?:
                        self::defaults()["mysql"] ?:
                        config("database.connections.mysql"),
                        array_filter([
                            "database" => $config["datablase"] ?? "",
                            "prefix" => $config["prefix"] ?? "",
                        ]),
                    );
                }
                return $config;

            // Just make sure Laravel supports remaining cases
            default:
                if (!empty(config("database.connections.$type"))) {
                    Log::debug("$requested/$type not managed but supported");
                    return settings("database.$type") ?:
                        self::defaults()[$type] ?:
                        config("database.connections.$type");
                } else {
                    Log::debug("$requested/$type unsupported");
                }
        }

        // Fallback to Laravel default
        return self::defaults()[$default_driver] ?:
            config("database.connections.$default_driver") ?:
            [];
    }
}
