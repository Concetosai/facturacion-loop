<?php

use FilacheckPro\Rules\LargeOptionListSearchableRule;

it('detects Select with many options but no searchable', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('country')
                ->options([
                    'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E',
                    'f' => 'F', 'g' => 'G', 'h' => 'H', 'i' => 'I', 'j' => 'J',
                    'k' => 'K',
                ]),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new LargeOptionListSearchableRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('searchable()', $violations);
});

it('passes when searchable is present', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('country')
                ->options([
                    'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E',
                    'f' => 'F', 'g' => 'G', 'h' => 'H', 'i' => 'I', 'j' => 'J',
                    'k' => 'K',
                ])
                ->searchable(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new LargeOptionListSearchableRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when options count is less than 10', function () {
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
                    'draft' => 'Draft',
                    'published' => 'Published',
                    'archived' => 'Archived',
                ]),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new LargeOptionListSearchableRule, $code);

    $this->assertNoViolations($violations);
});

it('detects Select when searchable is commented out', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('country')
                ->options([
                    'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E',
                    'f' => 'F', 'g' => 'G', 'h' => 'H', 'i' => 'I', 'j' => 'J',
                    'k' => 'K',
                ])
                // ->searchable(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new LargeOptionListSearchableRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('searchable()', $violations);
});

it('detects CheckboxList with many options', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\CheckboxList;

class TestResource
{
    public function form(): array
    {
        return [
            CheckboxList::make('tags')
                ->options([
                    'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E',
                    'f' => 'F', 'g' => 'G', 'h' => 'H', 'i' => 'I', 'j' => 'J',
                    'k' => 'K',
                ]),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new LargeOptionListSearchableRule, $code);

    $this->assertViolationCount(1, $violations);
});
