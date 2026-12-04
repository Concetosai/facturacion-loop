<?php

/**
 * FilaCheck Pro Configuration
 *
 * Customize the behavior of FilaCheck Pro rules.
 * Set 'enabled' to false to disable a rule entirely.
 */
return [
    /*
    |--------------------------------------------------------------------------
    | Performance Rules
    |--------------------------------------------------------------------------
    */
    'too-many-columns' => [
        'enabled' => true,
        'max_columns' => 10,
    ],

    'large-option-list-searchable' => [
        'enabled' => true,
    ],

    'heavy-closure-in-format-state' => [
        'enabled' => true,
    ],

    'stats-widget-polling-not-disabled' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Rules
    |--------------------------------------------------------------------------
    */
    'file-upload-missing-accepted-file-types' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Best Practices Rules
    |--------------------------------------------------------------------------
    */
    'string-icon-instead-of-enum' => [
        'enabled' => true,
    ],

    'string-font-weight-instead-of-enum' => [
        'enabled' => true,
    ],

    'deprecated-notification-action-namespace' => [
        'enabled' => true,
    ],

    'unnecessary-unique-ignore-record' => [
        'enabled' => true,
    ],

    'custom-theme-needed' => [
        'enabled' => true,
    ],

    'file-upload-missing-max-size' => [
        'enabled' => true,
    ],

    'bulk-action-missing-deselect' => [
        'enabled' => true,
    ],

    'enum-missing-filament-interfaces' => [
        'enabled' => true,
        'required_interfaces' => ['HasLabel'],
    ],

    /*
    |--------------------------------------------------------------------------
    | UX Rules
    |--------------------------------------------------------------------------
    */

    'flat-form-overload' => [
        'enabled' => true,
        'max_fields' => 8,
    ],

    'relationship-select-not-searchable' => [
        'enabled' => true,
    ],

    'missing-table-filters' => [
        'enabled' => true,
    ],

    'table-without-searchable-columns' => [
        'enabled' => true,
        'skip_widgets' => false,
    ],

    'filter-missing-indicator' => [
        'enabled' => true,
    ],
];
