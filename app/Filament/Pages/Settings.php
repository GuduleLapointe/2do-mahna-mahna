<?php
/**
 * Notes on database. Do not remove.
 *
 * Database settings follow core Laravel credentials structure, but limited to
 * settings that are relevant to external helpers library.
 *
 * Robust  supports only mysql or pgsql
 * OpenSim supports only sqlite, mysql or pgsql
 * Search, Events, Offline and Currency can align to OpenSim requirement.
 *
 * Common Helpers configuration in OpenSimulator server to implement in
 * settings
 *
 * Robust.HG.ini:
[LoginService]
     ; DestinationGuide = "${Const|BaseURL}/guide"
     ; AvatarPicker = "${Const|BaseURL}/avatars"
     SearchURL = "${Const|WebURL}/search/"
[GridInfoService]
     ;welcome = ${Const|BaseURL}/welcome
     ;economy = ${Const|BaseURL}/economy
     ;about = ${Const|BaseURL}/about
     ;register = ${Const|BaseURL}/register
     ;help = ${Const|BaseURL}/help
     ;password = ${Const|BaseURL}/password
     ;web_profile_url = http://webprofilesurl:ItsPort?name=[AGENT_NAME]
     ;web_profile_url = "${Const|WebURL}/profile/?name=[AGENT_NAME]&session_id=[SESSION_ID]"
 *
 * OpenSim.ini:
[Messaging]
     ; OfflineMessageURL = ${Const|BaseURL}/Offline.php
[DataSnapshot]
     ;DATA_SRV_MISearch = "http://metaverseink.com/cgi-bin/register.py"
     ;DATA_SRV_YourGrid = "${Const|WebURL}/helpers/register.php"
     DATA_SRV_2do = "https://2do.directory/helpers/register.php"
[Search]
    Module = "OpenSimSearch"
    ; SearchURL = "${Const|WebURL}/helpers/query.php"
    ; SearchURL = "${Const|WebURL}/helpers/query.php?gk=${Const|BaseURL}:${Const|PublicPort}"
[Economy]
     ; economymodule = {BetaGridLikeMoneyModule|DTLNSLMoneyModule|Gloebit}
     ; economy = ${Const|BaseURL}/economy // Same as Robust [GridInfoService] economy
[UserProfiles]
    AllowUserProfileWebURLs = true
 */

namespace App\Filament\Pages;

use App\Settings\GeneralSettings;
use App\Settings\HelpersSettings;
use App\Settings\EconomySettings;
use App\Settings\EventsSettings;
use App\Settings\DatabaseSettings;
use Filament\Pages\SettingsPage;

use BackedEnum;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\FusedGroup;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Facades\FilamentView;

use Illuminate\Support\Facades\Log;

class Settings extends SettingsPage
{
    protected static string $settings = GeneralSettings::class;
    // protected static string $helpers = HelpersSettings::class;
    // protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;
    protected static string|BackedEnum|null $navigationIcon = "carbon-locked";

    public function form(Schema $schema): Schema
    {
        $tzOptions = array_combine(
            timezone_identifiers_list(),
            timezone_identifiers_list(),
        );
        $prefix_helpers = settings("helpers.url_prefix");
        $prefix_economy = settings("economy.url_prefix");
        $prefix_events = settings("events.url_prefix");

        return $schema
            ->extraAttributes(["class" => "settings-form general-settings"])
            ->schema([
                // --------------------------------
                //    Implemented or in progress
                // --------------------------------
                Section::make(__("Application"))
                    ->icon("carbon-settings-adjust")
                    ->collapsible()
                    ->schema([
                        // TextInput::make("app_name")
                        //     ->label(__("Application Name"))
                        //     ->inlineLabel(), // inlineLabel here is fine
                        Select::make("general.timezone")
                            ->label(__("Timezone"))
                            ->options($tzOptions)
                            ->searchable()
                            ->inlineLabel(), // inlineLabel here is fine
                    ]),
                Section::make(__("Helpers"))
                    ->icon("carbon-connect")
                    ->collapsible()
                    ->columnSpanFull()
                    ->schema([
                        // search_register  /helpers/register.php
                        // search_query     /helpers/query.php
                        // web_profile      /profile
                        // web_assets       /assets
                        // web_map          /map
                        // web_guide        /helpers/guide.php
                        // web_textgen      /helpers/textgen.php
                        // status           /helpers/directory_info.php
                        TextInput::make("helpers.url_prefix")
                            ->label(__("Helpers base URL"))
                            ->inlineLabel()
                            ->prefix(url("/") . "/"),
                        // web_search       /search
                        TextInput::make("helpers.search_url")
                            ->label(__("OpenSimSearch - Query"))
                            ->belowContent(
                                __(
                                    "Enable the viewer in-world search feature, as set in :ini",
                                    [
                                        "ini" =>
                                            "OpenSim.ini -> [Search] -> SearchUrl",
                                    ],
                                ),
                            )
                            ->inlineLabel()
                            ->prefix("/$prefix_helpers/"),
                        TextInput::make("helpers.register")
                            ->label(__("OpenSimSearch - Registration"))
                            ->belowContent(
                                __(
                                    "List public parcels and objects in :opensimsearch module, as set in :ini",
                                    [
                                        "OpenSimSearch" => "OpenSimSearch",
                                        "ini" =>
                                            "OpenSim.ini -> [DataSnapshot] -> DATA_SRV_YourGrid",
                                    ],
                                ),
                            )
                            ->inlineLabel()
                            ->prefix("/$prefix_helpers/"),
                        // TextInput::make("helpers.robust_search_url")
                        //     ->label(__("Web Search URL"))
                        //     ->inlineLabel()
                        //     ->belowContent(
                        //         __(
                        //             "Enable search in V3 viewers, websites and widgets, set in :ini",
                        //             [
                        //                 "ini" =>
                        //                     "Robust[.HG].ini -> [LoginService] -> SearchURL",
                        //             ],
                        //         ),
                        //     ),
                        // TextInput::make("helpers.destination_guide")
                        //     ->label(__("Destination Guide URI"))
                        //     ->inlineLabel()
                        //     ->belowContent(
                        //         __(
                        //             "Enable Guide in V3 viewers, set in :robust_ini (grid-wide) and/or :opensim_ini (per region)",
                        //             [
                        //                 "robust_ini" =>
                        //                     "Robust[.HG].ini -> [LoginService] -> DestinationGuide",
                        //                 "opensim_ini" =>
                        //                     "OpenSim.ini -> [SimulatorFeatures] -> DestinationGuideURI",
                        //             ],
                        //         ),
                        //     ),
                        // // // Trace disabled, not properly implemented
                        // // // Hidden::make("database.trace")->default(
                        // // //     fn($get) => $this->buildTrace($get, $db_slug),
                        // // // ),
                        // // Section::make(__("Search Engine"))
                        //     ->description(
                        //         "General search services, single or multi-grid",
                        //     )
                        //     ->icon("carbon-cics-db2-connection")
                        //     ->collapsible()
                        //     ->columnSpanFull()
                        // ->schema([
                        $this->makeCredentialsFields(
                            "search",
                            __("Search Database"),
                        ),
                    ]),

                // ------------------------
                //    Not yet implemented
                // ------------------------
                // Section::make(__("Events"))
                //     ->icon("carbon-connect")
                //     ->collapsible()
                //     ->columnSpanFull()
                //     ->schema([
                //         TextInput::make("events.url_prefix")
                //             ->label(__("Events base URL"))
                //             ->inlineLabel()
                //             ->prefix(url("/") . "/"),
                //         $this->makeCredentialsFields("events", __("Events")),
                //     ]),
                // Section::make(__("Robust"))
                //     ->icon("carbon-connect")
                //     ->description(
                //         "Robust/OpenSim server databases, for grid helpers",
                //     )
                //     ->collapsible()
                //     ->columnSpanFull()
                //     ->schema([
                //         $this->makeCredentialsFields("robust", __("Robust")),
                //         $this->makeCredentialsFields("assets", __("Assets")),
                //         $this->makeCredentialsFields(
                //             "offline",
                //             __("Offline Messages"),
                //         ),
                //     ]),
                // // Not yet implemented:
                // Section::make(__("OpenSim"))
                //     ->description(
                //         "OpenSim server databases, shared with region simulators",
                //     )
                //     ->icon("carbon-cics-db2-connection")
                //     ->collapsible()
                //     ->columnSpanFull()
                //     ->schema([
                //         TextInput::make("economy.url_prefix")
                //             ->label(__("Economy base URL"))
                //             ->inlineLabel()
                //             ->prefix(url("/") . "/"),
                //         $this->makeCredentialsFields("opensim", __("OpenSim")),
                //         $this->makeCredentialsFields("estate", __("Estate")),
                //         $this->makeCredentialsFields(
                //             "currency",
                //             __("Currency"),
                //         ),
                //         $this->makeCredentialsFields("gloebit", __("Gloebit")),
                //     ]),
            ]);
    }

    protected function makeCredentialsFields($db_slug, $label = "")
    {
        $label = $label ?: $db_slug;

        $drivers = [
            "default" => __("Default (app storage)"),
            "mysql" => "MySQL",
            "pgsql" => "PostgreSQL",
            "sqlite" => "SQLite",
        ];
        if ($db_slug !== "robust") {
            $drivers["robust"] = "-> use Robust";
        }
        if ($db_slug !== "opensim") {
            $drivers["opensim"] = "-> use OpenSim";
        }
        if ($db_slug === "events") {
            $drivers["search"] = "-> use Search";
        }
        return FusedGroup::make([
            // Flex::make([
            Select::make("database.$db_slug.type")
                ->label(__("type"))
                ->placeholder(__("type"))
                ->extraAttributes([
                    "class" => "settings-database-name",
                ])
                ->options($drivers)
                ->selectablePlaceholder(false)
                ->required()
                ->default("default")
                ->grow(false)
                ->reactive()
                ->afterStateUpdated(
                    fn($state, $set, $get) => $this->refreshFormFields(
                        $state,
                        $set,
                        $get,
                        $db_slug,
                    ),
                ),
            TextInput::make("database.$db_slug.host")
                ->label(__("Host"))
                ->placeholder(__("Host"))
                // ->hidden(
                //     fn($get) => in_array($get("database.$db_slug.type"), [
                //         "default",
                //         "sqlite",
                //         "",
                //     ]),
                // )
                ->hidden($this->hideFor($db_slug, ["default", "sqlite"])),
            TextInput::make("database.$db_slug.port")
                ->label(__("Port"))
                ->placeholder(__("Port"))
                ->numeric()
                ->hidden($this->hideFor($db_slug, ["default", "sqlite"])),
            TextInput::make("database.$db_slug.database")
                ->label(__("Database"))
                ->placeholder(__("Database"))
                ->grow(true)
                ->hidden($this->hideFor($db_slug, ["default"])),
            TextInput::make("database.$db_slug.username")
                ->label(__("Username"))
                ->placeholder(__("Username"))
                ->autocomplete(false)
                ->hidden($this->hideFor($db_slug, ["default", "sqlite"])),
            TextInput::make("database.$db_slug.password")
                ->label(__("Password"))
                ->placeholder(__("Password"))
                ->autocomplete(false)
                ->password()
                ->hidden($this->hideFor($db_slug, ["default", "sqlite"])),
            TextInput::make("database.$db_slug.prefix")
                ->label(__("Prefix"))
                ->placeholder(__("Prefix"))
                ->grow(false)
                ->hidden($this->hideFor($db_slug))
                ->readonly($this->hideFor($db_slug, [], ["opensim", "robust"])),
            // ])
            //     ->columnSpanFull()
            //     ->from("md"),
        ])
            ->label($label)
            ->columns(7);
    }

    protected function hideFor(
        string $db_slug,
        array $types = [],
        $db_slugs = [],
    ) {
        $core_types = ["mysql", "pgsql", "sqlite"];
        return fn($get) => in_array($db_slug, $db_slugs) ||
            !in_array($get("database.$db_slug.type"), $core_types);
    }

    /**
     * Restore stored values for selected driver after type changed
     */
    protected function refreshFormFields($type, $set, $get, $db_slug)
    {
        // TODO: implement trace, to retrieve the latest saved config
        // for requested type instead of defaults.
        $previousConfig = DatabaseSettings::getConfig($db_slug);
        $selectedConfig = DatabaseSettings::getConfig($type) ?? $previousConfig;

        if (empty($previousConfig[$type]) || $type != $previousConfig[$type]) {
            // Log::debug("Updating $db_slug fields for $type");
            foreach ($selectedConfig as $key => $previousValue) {
                $set("database.$db_slug.$key", $previousValue);
            }
        }
    }

    /**
     * Keep trace of saved configs, per database and per type, to get
     * latest known config for the requested type instead of defaults.
     *
     * TODO: make it work (it doesn't)
     */
    // protected function buildTrace($get, $db_slug)
    // {

    //     $trace =
    //         settings("database.trace", DatabaseSettings::defaults())[
    //             $db_slug
    //         ] ?? [];
    //     // $trace = $get("database.trace.$db_slug") ?? [];
    //     $currentType = $get("database.$db_slug.type");

    //     // Met à jour la trace avec la config actuelle
    //     $trace["type"] = $currentType;
    //     $config = DatabaseSettings::getConfig($currentType);
    //     foreach ($config as $key => $value) {
    //         $value = $get("database.$db_slug.$key") ?? $value;
    //         // Log::debug("Set $key to $value");
    //         $config["$key"] = $get("database.$db_slug.$key") ?? $value;
    //     }
    //     $trace[$currentType] = $config;

    //     return [];
    // }

    protected function fillForm(): void
    {
        $this->callHook("beforeFill");

        $data = $this->mutateFormDataBeforeFill(
            [
                "general" => app(GeneralSettings::class)->toArray(),
                "helpers" => app(HelpersSettings::class)->toArray(),
                "economy" => app(EconomySettings::class)->toArray(),
                "events" => app(EventsSettings::class)->toArray(),
                "database" => app(DatabaseSettings::class)->toArray(),
            ],
            // array_merge(
            //     app(GeneralSettings::class)->toArray(),
            //     app(HelpersSettings::class)->toArray(),
            //     app(EconomySettings::class)->toArray(),
            //     app(EventsSettings::class)->toArray(),
            //     app(DatabaseSettings::class)->toArray(),
            // ),
        );

        $this->form->fill($data);

        $this->callHook("afterFill");
    }

    public function save(): void
    {
        if (!$this->canEdit()) {
            return;
        }

        try {
            $this->beginDatabaseTransaction();
            $this->callHook("beforeValidate");
            $data = $this->form->getState();
            // Log::debug("Data received: " . print_r($data, true));
            $this->callHook("afterValidate");
            $data = $this->mutateFormDataBeforeSave($data);
            $this->callHook("beforeSave");

            $settingsClasses = [
                app(GeneralSettings::class),
                app(HelpersSettings::class),
                app(EconomySettings::class),
                app(EventsSettings::class),
                app(DatabaseSettings::class),
            ];

            foreach ($settingsClasses as $prefix => $settingsClass) {
                $group = $settingsClass->group();
                if ($data[$group] ?? false) {
                    $settingsClass->fill(
                        // array_intersect_key($data[$prefix], $settingsClass->toArray()),
                        array_merge($settingsClass->toArray(), $data[$group]),
                    );
                    $settingsClass->save();
                }
            }

            $this->callHook("afterSave");
        } catch (Halt $exception) {
            $exception->shouldRollbackDatabaseTransaction()
                ? $this->rollBackDatabaseTransaction()
                : $this->commitDatabaseTransaction();

            return;
        } catch (Throwable $exception) {
            $this->rollBackDatabaseTransaction();

            throw $exception;
        }

        $this->commitDatabaseTransaction();

        $this->rememberData();

        $this->getSavedNotification()?->send();

        if ($redirectUrl = $this->getRedirectUrl()) {
            $this->redirect(
                $redirectUrl,
                navigate: FilamentView::hasSpaMode($redirectUrl),
            );
        }
    }

    public static function canAccess(): bool
    {
        return auth()->user()->isAdmin();
    }

    public function canEdit(): bool
    {
        return auth()->user()->isAdmin();
    }
}
