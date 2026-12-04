<?php

use FilacheckPro\Rules\RelationshipSelectNotSearchableRule;

it('detects Select with relationship but no searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('user_id')
                ->relationship('user', 'name'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new RelationshipSelectNotSearchableRule, $code);
    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('searchable()', $violations);
});

it('passes when Select has relationship and searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('user_id')
                ->relationship('user', 'name')
                ->searchable(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new RelationshipSelectNotSearchableRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when searchable comes before relationship in chain', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('user_id')
                ->searchable()
                ->relationship('user', 'name'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new RelationshipSelectNotSearchableRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('ignores non-Select components with relationship', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\CheckboxList;

class TestResource
{
    public function form(): array
    {
        return [
            CheckboxList::make('tags')
                ->relationship('tags', 'name'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new RelationshipSelectNotSearchableRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('detects when searchable is commented out', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('user_id')
                ->relationship('user', 'name')
                // ->searchable()
                ->preload(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new RelationshipSelectNotSearchableRule, $code);
    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('searchable()', $violations);
});

it('ignores Select without relationship', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('status')
                ->options([
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ]),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new RelationshipSelectNotSearchableRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('detects multiple relationship selects missing searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('user_id')
                ->relationship('user', 'name'),
            Select::make('category_id')
                ->relationship('category', 'title'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new RelationshipSelectNotSearchableRule, $code);
    $this->assertViolationCount(2, $violations);
});
