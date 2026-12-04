# Custom Pages

> **For planning agents**: Copy all relevant information from this file into
> your plan. The implementing agent will only see your plan, not this file.

Custom pages are standalone pages in a panel that don't belong to a Resource.
Use them for dashboards, reports, or any page that isn't CRUD.

## Commands

```
php artisan make:filament-page {Name} --no-interaction
php artisan make:filament-page {Name} --resource={Resource} --type=custom --no-interaction
```

| Flag            | Purpose                              |
| --------------- | ------------------------------------ |
| `--resource`    | Create page within a Resource        |
| `--type=custom` | Specify page type for resource pages |

## What to Include

| Element  | Why the Implementing Agent Needs It   |
| -------- | ------------------------------------- |
| Command  | So they scaffold correctly            |
| Location | So they know where the file goes      |
| Route    | For resource pages: the route pattern |
| Uses     | Traits needed (InteractsWithRecord)   |
| Register | Must add to resource's getPages()     |
| Content  | What the page displays                |

## Plan Format: Standalone Page

```
Page: Dashboard
  Command: php artisan make:filament-page Dashboard --no-interaction
  Location: App\Filament\Pages\Dashboard
  Docs: https://filamentphp.com/docs/5.x/panels/pages

  Navigation:
    Group: none (top level)
    Icon: Heroicon::Home
    Sort: -2

  Content:
    - StatsOverviewWidget showing key metrics
    - RecentOrdersWidget showing latest orders
```

## Plan Format: Resource Page (Without Record)

For resource pages that don't operate on a single record (e.g., bulk operations,
reports):

```
Page: SortUsers
  Command: php artisan make:filament-page SortUsers --resource=UserResource --type=custom --no-interaction
  Location: App\Filament\Resources\Users\Pages\SortUsers
  Docs: https://filamentphp.com/docs/5.x/panels/resources/custom-pages

  Route: /sort
  Register:
    Key: sort
    In: UserResource::getPages()

  Content:
    - Drag-and-drop reordering of all users
    - Save order button
```

## Plan Format: Resource Page (With Record)

For pages tied to a specific record, use the `InteractsWithRecord` concern:

```
Page: ManageOrderItems
  Command: php artisan make:filament-page ManageOrderItems --resource=OrderResource --type=custom --no-interaction
  Location: App\Filament\Resources\Orders\Pages\ManageOrderItems
  Docs: https://filamentphp.com/docs/5.x/panels/resources/custom-pages

  Uses: Filament\Resources\Pages\Concerns\InteractsWithRecord
  Route: /{record}/manage-items
  Register:
    Key: manage-items
    In: OrderResource::getPages()

  Mount: Resolve record from route parameter

  Content:
    - Drag-and-drop reordering of order items
    - Inline quantity editing
```

### What InteractsWithRecord Provides

The implementing agent needs to know what this concern gives them:

| Feature               | Description                                      |
|-----------------------| ------------------------------------------------ |
| `$this->getRecord()`  | The resolved Eloquent model instance             |
| `resolveRecord($key)` | Resolves record from route parameter             |
| `getRecord()`         | Returns record (aborts 404 if null)              |
| `hasRecord()`         | Returns true if record is set                    |
| `getRecordTitle()`    | Returns display title for breadcrumbs/headings   |
| Authorization         | Automatically checks `canAccess()` on mount      |
| Breadcrumbs           | Includes resource and record in breadcrumb trail |
| Widget data           | Passes record to widgets via `getWidgetData()`   |
| Action support        | Record available to page actions                 |

Include this table in your plan so the implementing agent knows what's available
without looking it up.

### Route Registration

The route must be registered in the resource's `getPages()` method. Specify the
exact registration so the implementing agent can add it correctly:

```
Register:
  Key: manage-items
  In: OrderResource::getPages()
  Route pattern: /{record}/manage-items
  Page class: App\Filament\Resources\Orders\Pages\ManageOrderItems
```

**Route ordering matters**: Routes with `{record}` wildcard must be defined
after hard-coded routes in `getPages()`, or Laravel will match wildcards first.

Example order in plan:

```
OrderResource::getPages() order:
  1. index → /
  2. create → /create
  3. sort → /sort              ← Hard-coded path first
  4. view → /{record}
  5. edit → /{record}/edit
  6. manage-items → /{record}/manage-items  ← Wildcard paths after
```

If your custom page has a hard-coded route (like `/sort`), note that it must
come before wildcard routes in the implementing agent's code.

## Settings Pages

For application settings, use the Spatie Laravel Settings plugin.

**First, check if the app already has a settings pattern** - follow existing
conventions. If this is the first settings page, use spatie/laravel-settings.

### Commands

These commands must be included in the plan's Commands section:

```
# Create settings class (spatie/laravel-settings)
php artisan make:setting {Name} --no-interaction

# Create settings migration (spatie/laravel-settings)
php artisan make:settings-migration create_{name}_settings --no-interaction

# Create Filament settings page
php artisan make:filament-settings-page {PageName} {SettingsClass} --generate --no-interaction
```

The `--generate` flag creates form fields from the settings class properties.

### Plan Format

```
Settings Page: ManageGeneralSettings
  Package: filament/spatie-laravel-settings-plugin
  Docs: https://filamentphp.com/docs/5.x/panels/plugins/spatie-laravel-settings

  Commands:
    php artisan make:setting GeneralSettings --no-interaction
    php artisan make:settings-migration create_general_settings --no-interaction
    php artisan make:filament-settings-page ManageGeneralSettings GeneralSettings --generate --no-interaction

  Settings Class: App\Settings\GeneralSettings
    Properties:
      - site_name: string, default: 'My App'
      - site_active: bool, default: true
      - contact_email: string, default: ''

  Page Location: App\Filament\Pages\ManageGeneralSettings

  Navigation:
    Group: Settings
    Icon: Heroicon::Cog6Tooth
```

**Important**: All three commands must be in the plan. The implementing agent
needs to run them in order: settings class, migration, then page.

## Don't Write

| Bad (vague)                  | Good (specific)                                |
| ---------------------------- | ---------------------------------------------- |
| "Add a settings page"        | Settings page with class and properties        |
| "Custom page for orders"     | Specify if standalone or resource page         |
| "Page to manage order items" | Include InteractsWithRecord, route, register   |
| "Add to getPages()"          | Specify key, route pattern, and page class     |
| "Use InteractsWithRecord"    | List which features the page will use from it  |
| "Register the route"         | Specify exact route pattern and ordering needs |
