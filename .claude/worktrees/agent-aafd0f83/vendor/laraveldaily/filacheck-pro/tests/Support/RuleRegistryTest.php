<?php

use FilacheckPro\FilacheckProServiceProvider;
use FilacheckPro\Rules\BulkActionMissingDeselectRule;
use FilacheckPro\Rules\CustomThemeNeededRule;
use FilacheckPro\Rules\DeprecatedNotificationActionNamespaceRule;
use FilacheckPro\Rules\EnumMissingFilamentInterfacesRule;
use FilacheckPro\Rules\FileUploadMissingAcceptedFileTypesRule;
use FilacheckPro\Rules\FileUploadMissingMaxSizeRule;
use FilacheckPro\Rules\FilterMissingIndicatorRule;
use FilacheckPro\Rules\FlatFormOverloadRule;
use FilacheckPro\Rules\HeavyClosureInFormatStateRule;
use FilacheckPro\Rules\LargeOptionListSearchableRule;
use FilacheckPro\Rules\MissingTableFiltersRule;
use FilacheckPro\Rules\RelationshipSelectNotSearchableRule;
use FilacheckPro\Rules\StatsWidgetPollingNotDisabledRule;
use FilacheckPro\Rules\StringFontWeightInsteadOfEnumRule;
use FilacheckPro\Rules\StringIconInsteadOfEnumRule;
use FilacheckPro\Rules\TableWithoutSearchableColumnsRule;
use FilacheckPro\Rules\TooManyColumnsRule;
use FilacheckPro\Rules\UnnecessaryUniqueIgnoreRecordRule;

it('registers all rules from FilacheckProServiceProvider', function () {
    $rules = FilacheckProServiceProvider::rules();

    expect($rules)
        ->toBeArray()
        ->toEqual([
            TooManyColumnsRule::class,
            LargeOptionListSearchableRule::class,
            HeavyClosureInFormatStateRule::class,
            StatsWidgetPollingNotDisabledRule::class,
            FileUploadMissingAcceptedFileTypesRule::class,
            StringIconInsteadOfEnumRule::class,
            StringFontWeightInsteadOfEnumRule::class,
            DeprecatedNotificationActionNamespaceRule::class,
            UnnecessaryUniqueIgnoreRecordRule::class,
            CustomThemeNeededRule::class,
            FileUploadMissingMaxSizeRule::class,
            BulkActionMissingDeselectRule::class,
            EnumMissingFilamentInterfacesRule::class,
            FlatFormOverloadRule::class,
            RelationshipSelectNotSearchableRule::class,
            MissingTableFiltersRule::class,
            TableWithoutSearchableColumnsRule::class,
            FilterMissingIndicatorRule::class,
        ]);
});

it('cliRules returns all rules when no config file exists', function () {
    $originalDir = getcwd();
    $tempDir = sys_get_temp_dir().'/filacheck-pro-test-'.uniqid();
    mkdir($tempDir);

    try {
        chdir($tempDir);
        $rules = FilacheckProServiceProvider::cliRules();

        expect($rules)->toHaveCount(count(FilacheckProServiceProvider::rules()));
    } finally {
        chdir($originalDir);
        rmdir($tempDir);
    }
});

it('cliRules excludes rules disabled in config', function () {
    $originalDir = getcwd();
    $tempDir = sys_get_temp_dir().'/filacheck-pro-test-'.uniqid();
    mkdir($tempDir.'/config', 0755, true);

    file_put_contents($tempDir.'/config/filacheck-pro.php', "<?php\nreturn [\n    'table-without-searchable-columns' => ['enabled' => false],\n    'missing-table-filters' => ['enabled' => false],\n];\n");

    try {
        chdir($tempDir);
        $rules = FilacheckProServiceProvider::cliRules();

        expect($rules)
            ->not->toContain(TableWithoutSearchableColumnsRule::class)
            ->not->toContain(MissingTableFiltersRule::class)
            ->toHaveCount(count(FilacheckProServiceProvider::rules()) - 2);
    } finally {
        chdir($originalDir);
        unlink($tempDir.'/config/filacheck-pro.php');
        rmdir($tempDir.'/config');
        rmdir($tempDir);
    }
});

it('cliRules keeps rules that are explicitly enabled in config', function () {
    $originalDir = getcwd();
    $tempDir = sys_get_temp_dir().'/filacheck-pro-test-'.uniqid();
    mkdir($tempDir.'/config', 0755, true);

    file_put_contents($tempDir.'/config/filacheck-pro.php', "<?php\nreturn [\n    'table-without-searchable-columns' => ['enabled' => true],\n];\n");

    try {
        chdir($tempDir);
        $rules = FilacheckProServiceProvider::cliRules();

        expect($rules)
            ->toContain(TableWithoutSearchableColumnsRule::class)
            ->toHaveCount(count(FilacheckProServiceProvider::rules()));
    } finally {
        chdir($originalDir);
        unlink($tempDir.'/config/filacheck-pro.php');
        rmdir($tempDir.'/config');
        rmdir($tempDir);
    }
});