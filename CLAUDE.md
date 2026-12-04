# FacturacionLoop — Project Context

Sistema de facturación electrónica CFDI 4.0 (SAT México) para empresa única, sobre Laravel 13 + Filament v5 + PostgreSQL 18 + PHP 8.5, corriendo en Sail.

**Core value:** crear una factura CFDI 4.0 en Filament, timbrarla con Finkok (PAC) y obtener un XML timbrado con UUID válido ante el SAT.

## Stack específico del dominio

Librerías fiscales (ya en `composer.json`, no agregar alternativas sin aprobación):

- `eclipxe/cfdiutils` — generación y validación de XML CFDI 4.0.
- `phpcfdi/credentials` — lectura y operación con CSD (.cer, .key).
- `phpcfdi/finkok` — cliente SOAP del PAC Finkok.
- `phpcfdi/cfdi-cleaner` — limpieza previa al timbrado.
- `spatie/laravel-data` v4 — DTOs (ver convención abajo).
- `brick/math` / `bcmath` — aritmética exacta para Complemento Pagos 2.0.
- `typesense/typesense-php` + `laravel/scout` v11 — búsqueda full-text.

## Arquitectura

Layout estándar del proyecto — apégate a él; no introduzcas nuevas carpetas base sin aprobación:

- `app/Actions/` — casos de uso invocables (single-purpose). Subcarpetas por dominio:
  - `app/Actions/Cfdi/` — lifecycle CFDI: `CreateCfdiDraftAction`, `UpdateCfdiDraftAction`, `AssignFolioAction`, `BuildCfdiXmlAction`, `ValidateCfdiXsdAction`, `SealCfdiAction`, `StampCfdiAction`, `MarkCfdiFailedAction`.
  - `app/Actions/Calculations/` — cálculos fiscales con `brick/math`: `CalculateTaxesAction`, `CalculateTotalAction`, `CalculateCfdiTotalsAction`.
  - Raíz `app/Actions/` — acciones de Emisor/Receptor/Producto/CSD (`UploadCsdAction`, `ActivateCsdAction`, `DeactivateCsdAction`, `ValidateCsdExpiryAction`, `Update/Create*Action`).
- `app/Data/` — DTOs de Spatie Laravel Data. **Obligatorio** para pasar datos estructurados entre capas (Filament → Actions → Services). No uses arrays tipados con PHPDoc.
  - DTOs CFDI: `CfdiData`, `CfdiConceptoData`, `CfdiConceptoImpuestoData`, `CfdiRelacionadoData`, `CfdiTimbreData`, `CfdiDataMapper`.
  - DTOs cálculo: `TaxLineData`, `TaxResultData`, `TotalResultData`.
  - DTOs PAC: `app/Data/Pac/` — `PacStampRequest`, `PacStampResult`, `PacCancelRequest`, `PacCancelResult`, `PacStatus`.
- `app/Builders/` — Eloquent builders personalizados con `#[UseEloquentBuilder]` (ver `CfdiBuilder`, `CsdBuilder`).
- `app/Services/Pac/` — abstracción de PAC organizada en subcarpetas:
  - `Contracts/PacServiceInterface.php` — contrato. Nuevos PACs implementan esta interfaz sin tocar la pipeline de timbrado.
  - `Finkok/` — adapter v1: `FinkokPacService`, `FinkokFaultMapper`, `FinkokSettingsFactory`.
  - `Support/IdempotencyHash.php` — utilidades cross-PAC.
- `app/Enums/` — enums de estado (`CfdiStatus`, `CsdStatus`, `FinkokFaultCode`, `TipoDeComprobanteEnum`).
- `app/Jobs/` — `StampCfdiJob` orquesta la llamada al PAC. **Nunca** llames al PAC sincrónicamente desde una acción de Filament.
- `app/Filament/` — `Resources/`, `Pages/`, `Widgets/`. `EmisorSettings` es un singleton settings page; `CsdExpiryWarningWidget` muestra alerta de vencimiento.

## Convenciones locales

- **DTOs sobre arrays.** Usa o reusa un DTO en `app/Data/` antes de crear uno nuevo. Revisa existentes primero (`CfdiData`, `CfdiConceptoData`, `CfdiConceptoImpuestoData`, `CfdiRelacionadoData`, `CfdiTimbreData`, `EmisorData`, `ReceptorData`, `ProductoData`, `ProductoAduanaData`, `CsdData`, `UploadCsdData`, `TaxLineData`, `TaxResultData`, `TotalResultData`, `Pac/*`). Usa `CfdiDataMapper` para mapear entre `CfdiData` y la representación que consume `eclipxe/cfdiutils`.
- **Nombres de relación explícitos.** En Eloquent, DTOs anidados y `->relationship()` de Filament usa el nombre completo del modelo relacionado en camelCase (`productoAduana()`, no `aduana()`). Evita abreviaciones que confundan a quien lea el código sin contexto.
- **CSD cifrado siempre.** La `.key` y su passphrase nunca se almacenan en texto plano: `Crypt::encryptString` para los bytes de la .key + cast `'encrypted'` Eloquent para el passphrase. La `.cer` sí se guarda sin cifrar (se necesita cruda al firmar cada factura).
- **Activación explícita de CSD.** Subir un CSD nunca lo activa: requiere `ActivateCsdAction` aparte. Regla de negocio en la capa de dominio.
- **Tablas con pluralización española.** Modelos SAT con nombres en español necesitan `protected $table` explícito (Laravel auto-pluraliza en inglés). Ver `TipoDeComprobante::$table = 'tipos_comprobante'`.
- **ValidaRfc requiere flag `/u`.** La regla `app/Rules/ValidaRfc.php` usa regex con flag Unicode — sin `/u`, Ñ (2 bytes UTF-8) rompe RFCs mexicanos válidos. No es `ImplicitRule`: combínala con `required` si la presencia importa.
- **Precisión decimal CFDI.** `precio_unitario` y campos monetarios usan `decimal(12,6)` (6 decimales requeridos por CFDI 4.0 para ValorUnitario). Cálculos de Pagos 2.0 con `brick/math` o `bcmath`, nunca floats.
- **Filament v5 `deferLoading()`** en Resources que leen catálogos grandes (`ClaveProdServ` ~53K, `ClaveUnidad` ~2K). Selects de esos catálogos usan `getSearchResultsUsing()` con límite de 50 — no cargues todas las opciones.
- **Filament v5 row actions** viven en la tabla vía `recordActions()`, no en `ListRecords`. Actions se importan de `Filament\Actions\*`, nunca de `Filament\Tables\Actions\*` ni `Filament\Forms\Actions\*`.
- **Filament v5 property types** al sobrescribir: `$navigationIcon: string|BackedEnum|null`, `$navigationGroup: string|UnitEnum|null`, `$view: string` (instance, no static) en `Page`/`Widget`.

## Planificación GSD

El proyecto usa GSD (Get Shit Done) para planificación spec-driven. No edites artefactos de `.planning/` a mano sin usar los comandos `/gsd:*`:

- `.planning/PROJECT.md` — requirements y decisiones clave.
- `.planning/ROADMAP.md` — fases 1–9 + Phase 3.1 (insertada) + Phase 10 (ProductoAduana maestro para CCE 2.0).
- `.planning/STATE.md` — posición actual; fuente de verdad del progreso.
- `.planning/phases/<NN-slug>/` — cada fase con `PLAN.md`, `CONTEXT.md`, verificaciones.

Estado actual (verifica con `STATE.md` — puede haber avanzado): milestone v1.0 `executing`, Phase 04 (CFDI base y timbrado) en ejecución (plan 1 de 14); Phases 1, 2, 3, 3.1, 10 completadas; Phases 5–9 aún no iniciadas.

## Comandos útiles

- `vendor/bin/sail artisan sat:export-csv` — convierte XLS del SAT a CSV para seeders (reemplaza exportación manual).
- Pipeline de tests: `vendor/bin/sail artisan test --compact --filter=<name>` — nunca corras toda la suite sin filtro.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application and its main Laravel ecosystems package & versions are below. You are an expert with them all. Ensure you abide by these specific packages & versions.

- php - 8.5
- filament/filament (FILAMENT) - v5
- laravel/framework (LARAVEL) - v13
- laravel/prompts (PROMPTS) - v0
- laravel/scout (SCOUT) - v11
- livewire/livewire (LIVEWIRE) - v4
- larastan/larastan (LARASTAN) - v3
- laravel/boost (BOOST) - v2
- laravel/mcp (MCP) - v0
- laravel/pail (PAIL) - v1
- laravel/pint (PINT) - v1
- laravel/sail (SAIL) - v1
- pestphp/pest (PEST) - v4
- phpunit/phpunit (PHPUNIT) - v12
- rector/rector (RECTOR) - v2

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `vendor/bin/sail npm run build`, `vendor/bin/sail npm run dev`, or `vendor/bin/sail composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Artisan

- Run Artisan commands directly via the command line (e.g., `vendor/bin/sail artisan route:list`). Use `vendor/bin/sail artisan list` to discover available commands and `vendor/bin/sail artisan [command] --help` to check parameters.
- Inspect routes with `vendor/bin/sail artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `vendor/bin/sail artisan config:show app.name`, `vendor/bin/sail artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `vendor/bin/sail artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `vendor/bin/sail artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== sail rules ===

# Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands with `vendor/bin/sail`. Examples:
    - Run Artisan Commands: `vendor/bin/sail artisan migrate`
    - Install Composer packages: `vendor/bin/sail composer install`
    - Execute Node commands: `vendor/bin/sail npm run dev`
    - Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `vendor/bin/sail artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `vendor/bin/sail artisan list` and check their parameters with `vendor/bin/sail artisan [command] --help`.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `vendor/bin/sail artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/sail bin pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test --format agent`, simply run `vendor/bin/sail bin pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `vendor/bin/sail artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `vendor/bin/sail artisan make:test --pest SomeFeatureTest` instead of `vendor/bin/sail artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `vendor/bin/sail artisan test --compact` or filter: `vendor/bin/sail artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

=== filament/filament rules ===

## Filament

- Filament is a Laravel UI framework built on Livewire, Alpine.js, and Tailwind CSS. UIs are defined in PHP via fluent, chainable components. Follow existing conventions in this app.
- Use the `search-docs` tool for official documentation on Artisan commands, code examples, testing, relationships, and idiomatic practices. If `search-docs` is unavailable, refer to https://filamentphp.com/docs.

### Artisan

- Always use Filament-specific Artisan commands to create files. Find available commands with the `list-artisan-commands` tool, or run `php artisan --help`.
- Inspect required options before running, and always pass `--no-interaction`.

### Patterns

Always use static `make()` methods to initialize components. Most configuration methods accept a `Closure` for dynamic values.

Use `Get $get` to read other form field values for conditional logic:

<code-snippet name="Conditional form field visibility" lang="php">
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

Select::make('type')
    ->options(CompanyType::class)
    ->required()
    ->live(),

TextInput::make('company_name')
    ->required()
    ->visible(fn (Get $get): bool => $get('type') === 'business'),

</code-snippet>

Use `Set $set` inside `->afterStateUpdated()` on a `->live()` field to mutate another field reactively. Prefer `->live(onBlur: true)` on text inputs to avoid per-keystroke updates:

<code-snippet name="Reactive field update" lang="php">
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

TextInput::make('title')
    ->required()
    ->live(onBlur: true)
    ->afterStateUpdated(fn (Set $set, ?string $state) => $set(
        'slug',
        Str::slug($state ?? ''),
    )),

TextInput::make('slug')
    ->required(),

</code-snippet>

Compose layout by nesting `Section` and `Grid`. Children need explicit `->columnSpan()` or `->columnSpanFull()`:

<code-snippet name="Section and Grid layout" lang="php">
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

Section::make('Details')
    ->schema([
        Grid::make(2)->schema([
            TextInput::make('first_name')
                ->columnSpan(1),
            TextInput::make('last_name')
                ->columnSpan(1),
            TextInput::make('bio')
                ->columnSpanFull(),
        ]),
    ]),

</code-snippet>

Use `Repeater` for inline `HasMany` management. `->relationship()` with no args binds to the relationship matching the field name:

<code-snippet name="Repeater for HasMany" lang="php">
use Filament\Forms\Components\Repeater;

Repeater::make('qualifications')
    ->relationship()
    ->schema([
        TextInput::make('institution')
            ->required(),
        TextInput::make('qualification')
            ->required(),
    ])
    ->columns(2),

</code-snippet>

Use `state()` with a `Closure` to compute derived column values:

<code-snippet name="Computed table column value" lang="php">
use Filament\Tables\Columns\TextColumn;

TextColumn::make('full_name')
    ->state(fn (User $record): string => "{$record->first_name} {$record->last_name}"),

</code-snippet>

Use `SelectFilter` for enum or relationship filters, and `Filter` with a `->query()` closure for custom logic:

<code-snippet name="Table filters" lang="php">
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

SelectFilter::make('status')
    ->options(UserStatus::class),

SelectFilter::make('author')
    ->relationship('author', 'name'),

Filter::make('verified')
    ->query(fn (Builder $query) => $query->whereNotNull('email_verified_at')),

</code-snippet>

Actions are buttons that encapsulate optional modal forms and behavior:

<code-snippet name="Action with modal form" lang="php">
use Filament\Actions\Action;

Action::make('updateEmail')
    ->schema([
        TextInput::make('email')
            ->email()
            ->required(),
    ])
    ->action(fn (array $data, User $record) => $record->update($data)),

</code-snippet>

### Testing

Testing setup (requires `pestphp/pest-plugin-livewire` in `composer.json`):

- Always call `$this->actingAs(User::factory()->create())` before testing panel functionality.
- For edit pages, pass `['record' => $user->id]`, use `->call('save')` (not `->call('create')`), and do not assert `->assertRedirect()` (edit pages do not redirect after save).

<code-snippet name="Table test" lang="php">
use function Pest\Livewire\livewire;

livewire(ListUsers::class)
    ->assertCanSeeTableRecords($users)
    ->searchTable($users->first()->name)
    ->assertCanSeeTableRecords($users->take(1))
    ->assertCanNotSeeTableRecords($users->skip(1));

</code-snippet>

<code-snippet name="Create resource test" lang="php">
use function Pest\Laravel\assertDatabaseHas;

livewire(CreateUser::class)
    ->fillForm([
        'name' => 'Test',
        'email' => 'test@example.com',
    ])
    ->call('create')
    ->assertNotified()
    ->assertHasNoFormErrors()
    ->assertRedirect();

assertDatabaseHas(User::class, [
    'name' => 'Test',
    'email' => 'test@example.com',
]);

</code-snippet>

<code-snippet name="Edit resource test" lang="php">
livewire(EditUser::class, ['record' => $user->id])
    ->fillForm(['name' => 'Updated'])
    ->call('save')
    ->assertNotified()
    ->assertHasNoFormErrors();

assertDatabaseHas(User::class, [
    'id' => $user->id,
    'name' => 'Updated',
]);

</code-snippet>

<code-snippet name="Testing validation" lang="php">
livewire(CreateUser::class)
    ->fillForm([
        'name' => null,
        'email' => 'invalid-email',
    ])
    ->call('create')
    ->assertHasFormErrors([
        'name' => 'required',
        'email' => 'email',
    ])
    ->assertNotNotified();

</code-snippet>

Use `->callAction(DeleteAction::class)` for page actions, or `->callAction(TestAction::make('name')->table($record))` for table actions:

<code-snippet name="Calling actions" lang="php">
use Filament\Actions\Testing\TestAction;

livewire(ListUsers::class)
    ->callAction(TestAction::make('promote')->table($user), [
        'role' => 'admin',
    ])
    ->assertNotified();

</code-snippet>

### Correct Namespaces

- Form fields (`TextInput`, `Select`, `Repeater`, etc.): `Filament\Forms\Components\`
- Infolist entries (`TextEntry`, `IconEntry`, etc.): `Filament\Infolists\Components\`
- Layout components (`Grid`, `Section`, `Fieldset`, `Tabs`, `Wizard`, etc.): `Filament\Schemas\Components\`
- Schema utilities (`Get`, `Set`, etc.): `Filament\Schemas\Components\Utilities\`
- Table columns (`TextColumn`, `IconColumn`, etc.): `Filament\Tables\Columns\`
- Table filters (`SelectFilter`, `Filter`, etc.): `Filament\Tables\Filters\`
- Actions (`DeleteAction`, `CreateAction`, etc.): `Filament\Actions\`. Never use `Filament\Tables\Actions\`, `Filament\Forms\Actions\`, or any other sub-namespace for actions.
- Icons: `Filament\Support\Icons\Heroicon` enum (e.g., `Heroicon::PencilSquare`)

### Common Mistakes

- **Never assume public file visibility.** File visibility is `private` by default. Always use `->visibility('public')` when public access is needed.
- **Never assume full-width layout.** `Grid`, `Section`, `Fieldset`, and `Repeater` do not span all columns by default.
- **Use `Select::make('author_id')->relationship('author', 'name')` for BelongsTo fields.** `BelongsToSelect` does not exist in v4.
- **`Repeater` uses `->schema()`, not `->fields()`.**
- **Never add `->dehydrated(false)` to fields that need to be saved.** It strips the value from form state before `->action()` or the save handler runs. Only use it for helper/UI-only fields.
- **Use correct property types when overriding `Page`, `Resource`, and `Widget` properties.** These properties have union types or changed modifiers that must be preserved:
  - `$navigationIcon`: `protected static string | BackedEnum | null` (not `?string`)
  - `$navigationGroup`: `protected static string | UnitEnum | null` (not `?string`)
  - `$view`: `protected string` (not `protected static string`) on `Page` and `Widget` classes

=== filament/blueprint rules ===

## Filament Blueprint

You are writing Filament v5 implementation plans. Plans must be specific enough
that an implementing agent can write code without making decisions.

**Start here**: Read
`/vendor/filament/blueprint/resources/markdown/planning/overview.md` for plan format,
required sections, and what to clarify with the user before planning.

</laravel-boost-guidelines>
