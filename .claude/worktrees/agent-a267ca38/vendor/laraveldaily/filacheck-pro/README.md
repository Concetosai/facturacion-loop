# FilaCheck Pro

Premium rules for FilaCheck - performance optimization, best practices, and advanced static analysis for Filament projects.

## Installation

1. Configure the private repository:

```bash
composer config repositories.filacheck composer https://satis.filamentexamples.com
composer config --auth http-basic.satis.filamentexamples.com "your-email" "your-license-key"
```

2. Install the package:

```bash
composer require laraveldaily/filacheck-pro --dev
```

3. (Optional) Publish the configuration file to customize rule settings:

```bash
php artisan vendor:publish --tag=filacheck-pro-config
```

The config file allows you to tune rule thresholds and enable or disable individual rules. For example, to disable the `too-many-columns` rule:

```php
// config/filacheck-pro.php
'too-many-columns' => [
    'enabled' => false,
    'max_columns' => 10,
],
```

All rules are enabled by default.

## Rules

FilaCheck Pro adds 19 additional rules to complement the free FilaCheck rules:

### Performance Rules (4 rules)

| Rule | Description | Fixable |
|------|-------------|---------|
| `too-many-columns` | Warns when tables have more than 10 columns | No |
| `large-option-list-searchable` | Suggests `->searchable()` for lists with 10+ options | No |
| `heavy-closure-in-format-state` | Detects database queries inside `formatStateUsing()` closures that cause N+1 issues | No |
| `stats-widget-polling-not-disabled` | Warns when `StatsOverviewWidget` uses the default 5-second polling interval | Yes |

### Security Rules (1 rule)

| Rule | Description | Fixable |
|------|-------------|---------|
| `file-upload-missing-accepted-file-types` | Warns when `FileUpload` or `SpatieMediaLibraryFileUpload` is missing `acceptedFileTypes()` or `image()` | No |

### Best Practices Rules (8 rules)

| Rule | Description | Fixable |
|------|-------------|---------|
| `string-icon-instead-of-enum` | Detects string icons like `'heroicon-o-pencil'` - use `Heroicon::Pencil` enum instead | Yes |
| `string-font-weight-instead-of-enum` | Detects string font weights like `'bold'` - use `FontWeight::Bold` enum instead | Yes |
| `deprecated-notification-action-namespace` | Detects deprecated `Filament\Notifications\Actions\Action` namespace - use `Filament\Actions\Action` instead | Yes |
| `unnecessary-unique-ignore-record` | Detects `->unique(ignoreRecord: true)` which is now the default in Filament v4 | Yes |
| `custom-theme-needed` | Detects Blade files using Tailwind CSS classes without a custom Filament theme configured | No |
| `file-upload-missing-max-size` | Warns when `FileUpload` or `SpatieMediaLibraryFileUpload` is missing `maxSize()` | No |
| `bulk-action-missing-deselect` | Warns when `BulkAction` is missing `deselectRecordsAfterCompletion()` | Yes |
| `enum-missing-filament-interfaces` | Warns when enums cast in Eloquent models are missing Filament interfaces like `HasLabel` | No |

### UX Suggestions Rules (5 rules)

| Rule | Description | Fixable |
|------|-------------|---------|
| `flat-form-overload` | Warns when form schema has more than 8 fields without any layout grouping (Sections, Tabs, Fieldsets, etc.) | No |
| `relationship-select-not-searchable` | Warns when `Select` with `relationship()` is missing `searchable()` | No |
| `missing-table-filters` | Warns when table has filterable columns (boolean, badge, icon) but no filters defined | No |
| `table-without-searchable-columns` | Warns when table has text columns but none are searchable | No |
| `filter-missing-indicator` | Warns when custom `Filter` has a `schema()` but no `indicateUsing()` or `indicator()` for active filter badges | No |

## Usage

Once installed, the pro rules are automatically registered. Simply run FilaCheck as usual:

```bash
vendor/bin/filacheck
```

You'll now see all 32 rules (14 free + 18 pro) being applied.

## Example Output

```
Scanning: app/Filament

..x..x.....x.

deprecated-reactive (Deprecated Code)
  app/Filament/Resources/UserResource.php
    Line 45: The `reactive()` method is deprecated.
      → Use `live()` instead of `reactive()`.

select-relationship-preload (Performance)
  app/Filament/Resources/OrderResource.php
    Line 67: Select with `relationship()` is missing `preload()`.
      → Add `->preload()` to improve performance by eager loading relationship options.

string-icon-instead-of-enum (Best Practices)
  app/Filament/Resources/PostResource.php
    Line 78: String icons are deprecated in favor of the Heroicon enum.
      → Use `Heroicon::Pencil` instead of `'heroicon-o-pencil'`.

Rules: 10 passed, 3 failed
Issues: 3 warning(s)
```

## License

Proprietary. See your license agreement for details.
