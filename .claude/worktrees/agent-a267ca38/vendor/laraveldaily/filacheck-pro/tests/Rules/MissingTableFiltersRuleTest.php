<?php

use FilacheckPro\Rules\MissingTableFiltersRule;

it('detects table with BooleanColumn but no filters', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                BooleanColumn::make('is_active'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new MissingTableFiltersRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('filterable columns', $violations);
});

it('passes when table has filters defined', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\BooleanColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name'),
                BooleanColumn::make('is_active'),
            ])
            ->filters([
                SelectFilter::make('is_active'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new MissingTableFiltersRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when table has no filterable columns', function () {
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

    $violations = $this->scanCode(new MissingTableFiltersRule, $code);

    $this->assertNoViolations($violations);
});

it('detects table with IconColumn but no filters', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('status'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new MissingTableFiltersRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('filterable columns', $violations);
});

it('detects table with TextColumn using badge but no filters', function () {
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
                TextColumn::make('status')->badge(),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new MissingTableFiltersRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('filterable columns', $violations);
});

it('passes when filters call exists with array', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TestResource
{
    public function table(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('status'),
            ])
            ->filters([
                TernaryFilter::make('active'),
            ]);
    }
}
PHP;

    $violations = $this->scanCode(new MissingTableFiltersRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when table has empty columns array', function () {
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

    $violations = $this->scanCode(new MissingTableFiltersRule, $code);

    $this->assertNoViolations($violations);
});
