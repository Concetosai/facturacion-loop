<?php

use FilacheckPro\Rules\UnnecessaryUniqueIgnoreRecordRule;

it('detects unnecessary ignoreRecord true', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\TextInput;

class TestResource
{
    public function form(): array
    {
        return [
            TextInput::make('email')
                ->unique(ignoreRecord: true)
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new UnnecessaryUniqueIgnoreRecordRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('ignoreRecord: true', $violations);
});

it('passes when unique has no ignoreRecord', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\TextInput;

class TestResource
{
    public function form(): array
    {
        return [
            TextInput::make('email')
                ->unique()
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new UnnecessaryUniqueIgnoreRecordRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when ignoreRecord is false', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\TextInput;

class TestResource
{
    public function form(): array
    {
        return [
            TextInput::make('email')
                ->unique(ignoreRecord: false)
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new UnnecessaryUniqueIgnoreRecordRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when unique has other parameters', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\TextInput;

class TestResource
{
    public function form(): array
    {
        return [
            TextInput::make('email')
                ->unique(table: 'users', column: 'email')
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new UnnecessaryUniqueIgnoreRecordRule, $code);

    $this->assertNoViolations($violations);
});

it('marks violations as fixable', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function form(): array
    {
        return [
            TextInput::make('email')->unique(ignoreRecord: true),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new UnnecessaryUniqueIgnoreRecordRule, $code);

    $this->assertViolationIsFixable($violations);
});

it('fixes by removing ignoreRecord parameter when it is the only argument', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function form(): array
    {
        return [
            TextInput::make('email')->unique(ignoreRecord: true),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new UnnecessaryUniqueIgnoreRecordRule, $code);

    expect($fixedCode)->toContain('->unique()');
    expect($fixedCode)->not->toContain('ignoreRecord: true');
});

it('fixes by removing ignoreRecord parameter while keeping other parameters', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function form(): array
    {
        return [
            TextInput::make('email')->unique(table: 'users', ignoreRecord: true),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new UnnecessaryUniqueIgnoreRecordRule, $code);

    expect($fixedCode)->toContain("->unique(table: 'users')");
    expect($fixedCode)->not->toContain('ignoreRecord: true');
});
