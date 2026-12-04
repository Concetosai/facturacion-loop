<?php

use FilacheckPro\Rules\StringFontWeightInsteadOfEnumRule;

it('detects string font weight usage', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')
                ->weight('bold'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringFontWeightInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
    $this->assertViolationContains('FontWeight enum', $violations);
});

it('passes when FontWeight enum is used', function () {
    $code = <<<'PHP'
<?php

use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')
                ->weight(FontWeight::Bold),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringFontWeightInsteadOfEnumRule, $code);

    $this->assertNoViolations($violations);
});

it('ignores non-weight-value strings', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')
                ->weight('not-a-weight'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringFontWeightInsteadOfEnumRule, $code);

    $this->assertNoViolations($violations);
});

it('detects various font weight strings', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('a')->weight('thin'),
            TextColumn::make('b')->weight('semibold'),
            TextColumn::make('c')->weight('black'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringFontWeightInsteadOfEnumRule, $code);

    $this->assertViolationCount(4, $violations);
});

it('suggests correct enum case', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')
                ->weight('semibold'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringFontWeightInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
    expect($violations[0]->suggestion)->toContain('FontWeight::SemiBold');
});

it('marks violations as fixable', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')->weight('bold'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringFontWeightInsteadOfEnumRule, $code);

    $this->assertViolationIsFixable($violations);
});

it('fixes string weight to enum and adds import', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')->weight('bold'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringFontWeightInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->weight(FontWeight::Bold)');
    expect($fixedCode)->not->toContain("'bold'");
    expect($fixedCode)->toContain('use Filament\Support\Enums\FontWeight;');
});

it('does not duplicate import when already present', function () {
    $code = <<<'PHP'
<?php

use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')->weight('bold'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringFontWeightInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->weight(FontWeight::Bold)');
    expect(substr_count($fixedCode, 'use Filament\Support\Enums\FontWeight;'))->toBe(1);
});

it('adds import only once for multiple weight fixes', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('a')->weight('bold'),
            TextColumn::make('b')->weight('semibold'),
            TextColumn::make('c')->weight('thin'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringFontWeightInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->weight(FontWeight::Bold)');
    expect($fixedCode)->toContain('->weight(FontWeight::SemiBold)');
    expect($fixedCode)->toContain('->weight(FontWeight::Thin)');
    expect(substr_count($fixedCode, 'use Filament\Support\Enums\FontWeight;'))->toBe(1);
});

it('is case insensitive for weight strings', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('title')->weight('Bold'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringFontWeightInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
    expect($violations[0]->suggestion)->toContain('FontWeight::Bold');
});
