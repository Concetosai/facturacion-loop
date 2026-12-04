<?php

use FilacheckPro\Rules\FilterMissingIndicatorRule;

it('detects custom filter with schema but no indicator', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;

class TestResource
{
    public function table(): array
    {
        return [
            Filter::make('created_at')
                ->schema([
                    DatePicker::make('from'),
                    DatePicker::make('until'),
                ]),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FilterMissingIndicatorRule, $code);
    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('no active indicator', $violations);
});

it('passes when indicateUsing is present', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;

class TestResource
{
    public function table(): array
    {
        return [
            Filter::make('created_at')
                ->schema([
                    DatePicker::make('from'),
                    DatePicker::make('until'),
                ])
                ->indicateUsing(fn () => 'Active'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FilterMissingIndicatorRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('passes when indicator is present', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;

class TestResource
{
    public function table(): array
    {
        return [
            Filter::make('created_at')
                ->schema([
                    DatePicker::make('from'),
                ])
                ->indicator('Created At'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FilterMissingIndicatorRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('ignores SelectFilter', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Filters\SelectFilter;

class TestResource
{
    public function table(): array
    {
        return [
            SelectFilter::make('status')
                ->schema([
                    // custom schema
                ]),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FilterMissingIndicatorRule, $code);
    $this->assertViolationCount(0, $violations);
});

it('detects when indicator is commented out', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;

class TestResource
{
    public function table(): array
    {
        return [
            Filter::make('created_at')
                ->schema([
                    DatePicker::make('from'),
                ])
                // ->indicateUsing(fn () => 'Active')
                ->query(fn ($query) => $query),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FilterMissingIndicatorRule, $code);
    $this->assertViolationCount(1, $violations);
});
