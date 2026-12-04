<?php

use FilacheckPro\Rules\FlatFormOverloadRule;

it('detects form with 9 fields and no layout components', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            TextInput::make('field1'),
            TextInput::make('field2'),
            TextInput::make('field3'),
            TextInput::make('field4'),
            TextInput::make('field5'),
            TextInput::make('field6'),
            TextInput::make('field7'),
            TextInput::make('field8'),
            TextInput::make('field9'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('9 fields', $violations);
});

it('passes when form has 8 or fewer fields', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            TextInput::make('field1'),
            TextInput::make('field2'),
            TextInput::make('field3'),
            TextInput::make('field4'),
            TextInput::make('field5'),
            TextInput::make('field6'),
            TextInput::make('field7'),
            TextInput::make('field8'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when form uses Section for grouping', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Section;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            Section::make('Personal Info')->schema([
                TextInput::make('field1'),
                TextInput::make('field2'),
                TextInput::make('field3'),
                TextInput::make('field4'),
                TextInput::make('field5'),
                TextInput::make('field6'),
            ]),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when schema has a mix of fields and Tabs', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Tabs;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            TextInput::make('name'),
            TextInput::make('email'),
            TextInput::make('phone'),
            Tabs::make('Details')->schema([
                TextInput::make('field1'),
                TextInput::make('field2'),
                TextInput::make('field3'),
                TextInput::make('field4'),
                TextInput::make('field5'),
                TextInput::make('field6'),
            ]),
            TextInput::make('address'),
            TextInput::make('city'),
            TextInput::make('state'),
            TextInput::make('zip'),
            TextInput::make('country'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('detects form with many fields even when one is a Select', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            TextInput::make('field1'),
            TextInput::make('field2'),
            TextInput::make('field3'),
            Select::make('field4')->options(['a' => 'A', 'b' => 'B']),
            TextInput::make('field5'),
            Toggle::make('field6'),
            TextInput::make('field7'),
            TextInput::make('field8'),
            TextInput::make('field9'),
            TextInput::make('field10'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(1, $violations);
});

it('passes when form uses Fieldset', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Fieldset;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            Fieldset::make('Personal Info')->schema([
                TextInput::make('field1'),
                TextInput::make('field2'),
            ]),
            TextInput::make('field3'),
            TextInput::make('field4'),
            TextInput::make('field5'),
            TextInput::make('field6'),
            TextInput::make('field7'),
            TextInput::make('field8'),
            TextInput::make('field9'),
            TextInput::make('field10'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when form uses Grid', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Grid;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            Grid::make(2)->schema([
                TextInput::make('field1'),
                TextInput::make('field2'),
            ]),
            TextInput::make('field3'),
            TextInput::make('field4'),
            TextInput::make('field5'),
            TextInput::make('field6'),
            TextInput::make('field7'),
            TextInput::make('field8'),
            TextInput::make('field9'),
            TextInput::make('field10'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when many fields are inside a layout component schema', function () {
    $code = <<<'PHP'
<?php
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Grid;
class TestResource
{
    public function form(): array
    {
        return $form->schema([
            Tabs::make()
                ->tabs([
                    Tab::make('General Info')
                        ->schema([
                            Grid::make()
                                ->schema([
                                    TextInput::make('field1'),
                                    TextInput::make('field2'),
                                    TextInput::make('field3'),
                                    TextInput::make('field4'),
                                    TextInput::make('field5'),
                                    TextInput::make('field6'),
                                    TextInput::make('field7'),
                                    TextInput::make('field8'),
                                    TextInput::make('field9'),
                                    Select::make('field10')->options(['a' => 'A']),
                                    TextInput::make('field11'),
                                    TextInput::make('field12'),
                                ]),
                        ]),
                ]),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('ignores schema calls with non-array arguments', function () {
    $code = <<<'PHP'
<?php
class TestResource
{
    public function form(): array
    {
        return $form->schema($this->getFields());
    }
}
PHP;

    $violations = $this->scanCode(new FlatFormOverloadRule, $code);
    $this->assertViolationCount(0, $violations);
});
