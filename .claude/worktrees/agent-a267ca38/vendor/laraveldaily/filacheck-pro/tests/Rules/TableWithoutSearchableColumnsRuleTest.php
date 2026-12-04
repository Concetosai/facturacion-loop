<?php

use FilacheckPro\Rules\TableWithoutSearchableColumnsRule;

it('detects table with text columns but no searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('email'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('searchable', $violations);
});

it('passes when at least one column is searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when table has no text columns', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('status'),
                BooleanColumn::make('active'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when table has empty columns', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('detects when searchable is commented out', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'), // ->searchable()
                TextColumn::make('email'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(1, $violations);
});

it('passes when TextInputColumn has searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextInputColumn::make('name')->searchable(),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('detects TextInputColumn without searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextInputColumn::make('name'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(1, $violations);
});

it('passes when table is inside a widget class and skip_widgets is enabled', function () {
    $app = new \Illuminate\Container\Container;
    \Illuminate\Container\Container::setInstance($app);
    $app->singleton('config', fn () => new \Illuminate\Config\Repository([
        'filacheck-pro' => [
            'table-without-searchable-columns' => [
                'skip_widgets' => true,
            ],
        ],
    ]));

    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('email'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('still flags widget tables when skip_widgets is disabled', function () {
    $app = new \Illuminate\Container\Container;
    \Illuminate\Container\Container::setInstance($app);
    $app->singleton('config', fn () => new \Illuminate\Config\Repository([
        'filacheck-pro' => [
            'table-without-searchable-columns' => [
                'skip_widgets' => false,
            ],
        ],
    ]));

    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('email'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(1, $violations);
});

it('ignores non-columns method calls', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns(3);
    }
}
PHP;

    $violations = $this->scanCode(new TableWithoutSearchableColumnsRule, $code);
    $this->assertViolationCount(0, $violations);
});
