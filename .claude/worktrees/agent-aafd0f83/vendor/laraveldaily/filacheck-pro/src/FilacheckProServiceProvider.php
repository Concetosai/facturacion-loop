<?php

namespace FilacheckPro;

use AgentDetector\AgentDetector;
use Filacheck\Reporting\ReporterFactory;
use Filacheck\Support\RuleRegistry;
use Filacheck\Support\RunContext;
use FilacheckPro\Reporting\JsonReporter;
use FilacheckPro\Rules\ActionMissingAuthorizationRule;
use FilacheckPro\Rules\BulkActionMissingDeselectRule;
use FilacheckPro\Rules\CustomThemeNeededRule;
use FilacheckPro\Rules\DeprecatedNotificationActionNamespaceRule;
use FilacheckPro\Rules\FileUploadMissingAcceptedFileTypesRule;
use FilacheckPro\Rules\FileUploadMissingMaxSizeRule;
use FilacheckPro\Rules\LargeOptionListSearchableRule;
use FilacheckPro\Rules\StringIconInsteadOfEnumRule;
use FilacheckPro\Rules\TooManyColumnsRule;
use FilacheckPro\Rules\StringFontWeightInsteadOfEnumRule;
use FilacheckPro\Rules\HeavyClosureInFormatStateRule;
use FilacheckPro\Rules\StatsWidgetPollingNotDisabledRule;
use FilacheckPro\Rules\FilterMissingIndicatorRule;
use FilacheckPro\Rules\FlatFormOverloadRule;
use FilacheckPro\Rules\MissingTableFiltersRule;
use FilacheckPro\Rules\RelationshipSelectNotSearchableRule;
use FilacheckPro\Rules\TableWithoutSearchableColumnsRule;
use FilacheckPro\Rules\EnumMissingFilamentInterfacesRule;
use FilacheckPro\Rules\UnnecessaryUniqueIgnoreRecordRule;
use Illuminate\Support\ServiceProvider;

class FilacheckProServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filacheck-pro.php', 'filacheck-pro');

        $this->publishes([
            __DIR__.'/../config/filacheck-pro.php' => config_path('filacheck-pro.php'),
        ], 'filacheck-pro-config');

        $rules = array_filter(static::rules(), function (string $ruleClass): bool {
            $name = (new $ruleClass)->name();
            try {
                return (bool) config("filacheck-pro.{$name}.enabled", true);
            } catch (\Throwable) {
                return true;
            }
        });

        $this->app->make(RuleRegistry::class)->register(array_values($rules));

        if ($this->app->runningInConsole()) {
            self::installAgentReporterIfNeeded();
        }
    }

    /** @return array<class-string<\Filacheck\Rules\Rule>> */
    public static function cliRules(): array
    {
        self::installAgentReporterIfNeeded();

        $configPath = getcwd().'/config/filacheck-pro.php';
        $config = file_exists($configPath) ? require $configPath : [];

        return array_values(array_filter(static::rules(), function (string $ruleClass) use ($config): bool {
            $name = (new $ruleClass)->name();

            return (bool) ($config[$name]['enabled'] ?? true);
        }));
    }

    /**
     * Detects whether filacheck is being invoked from inside an AI coding
     * agent (Claude Code, Cursor, etc.) and, if so, installs the JSON
     * reporter override on the free package's ReporterFactory. Mirrors the
     * nunomaduro/pao approach: the override package detects the agent and
     * swaps in a custom output renderer; the base package stays oblivious.
     *
     * Set FILACHECK_DISABLE_AGENT_MODE to opt out (mirrors PAO_DISABLE).
     */
    private static function installAgentReporterIfNeeded(): void
    {
        if (! class_exists(AgentDetector::class)) {
            return;
        }

        if (isset($_SERVER['FILACHECK_DISABLE_AGENT_MODE'])) {
            return;
        }

        if (! AgentDetector::detect()->isAgent) {
            return;
        }

        RunContext::markAgent();

        ReporterFactory::override(
            fn ($output, $verbose) => new JsonReporter($output)
        );
    }

    /** @return array<class-string<\Filacheck\Rules\Rule>> */
    public static function rules(): array
    {
        return [
            // Performance rules
            TooManyColumnsRule::class,
            LargeOptionListSearchableRule::class,
            HeavyClosureInFormatStateRule::class,
            StatsWidgetPollingNotDisabledRule::class,

            // Security rules
            FileUploadMissingAcceptedFileTypesRule::class,

            // Best Practices rules
            StringIconInsteadOfEnumRule::class,
            StringFontWeightInsteadOfEnumRule::class,
            DeprecatedNotificationActionNamespaceRule::class,
            UnnecessaryUniqueIgnoreRecordRule::class,
            CustomThemeNeededRule::class,
            FileUploadMissingMaxSizeRule::class,
            BulkActionMissingDeselectRule::class,
            EnumMissingFilamentInterfacesRule::class,

            // UX rules
            FlatFormOverloadRule::class,
            RelationshipSelectNotSearchableRule::class,
            MissingTableFiltersRule::class,
            TableWithoutSearchableColumnsRule::class,
            FilterMissingIndicatorRule::class,
        ];
    }
}
