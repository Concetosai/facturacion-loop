<?php

use FilacheckPro\Rules\BulkActionMissingDeselectRule;

it('detects BulkAction without deselectRecordsAfterCompletion', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete')
                ->label('Delete Selected')
                ->action(fn () => null),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('deselectRecordsAfterCompletion()', $violations);
});

it('passes when deselectRecordsAfterCompletion is present', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete')
                ->label('Delete Selected')
                ->action(fn () => null)
                ->deselectRecordsAfterCompletion(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertNoViolations($violations);
});

it('ignores unrelated components', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\Action;

class TestResource
{
    public function table(): array
    {
        return [
            Action::make('view')
                ->label('View'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertNoViolations($violations);
});

it('detects only the BulkAction missing deselect when multiple exist', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete')
                ->deselectRecordsAfterCompletion()
                ->action(fn () => null),
            BulkAction::make('export')
                ->label('Export Selected'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('passes when deselectRecordsAfterCompletion is before other methods', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete')
                ->deselectRecordsAfterCompletion()
                ->label('Delete Selected')
                ->action(fn () => null),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertNoViolations($violations);
});

it('detects BulkAction when deselectRecordsAfterCompletion is commented out', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete')
                ->label('Delete Selected')
                ->action(fn () => null)
                // ->deselectRecordsAfterCompletion(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('deselectRecordsAfterCompletion()', $violations);
});

it('detects bare BulkAction with no chained methods', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('marks violations as fixable', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete')
                ->label('Delete Selected')
                ->action(fn () => null),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertViolationIsFixable($violations);
});

it('fixes by adding deselectRecordsAfterCompletion to chained BulkAction', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete')
                ->label('Delete Selected')
                ->action(fn () => null),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new BulkActionMissingDeselectRule, $code);

    expect($fixedCode)->toContain('->deselectRecordsAfterCompletion()');
    expect($fixedCode)->toContain(<<<'EXPECTED'
            BulkAction::make('delete')
                ->label('Delete Selected')
                ->action(fn () => null)
                ->deselectRecordsAfterCompletion(),
EXPECTED);
});

it('passes when deselectRecordsAfterCompletion is after a multi-line closure action', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;
use Illuminate\Support\Collection;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('setActive')
                ->label('Set Active')
                ->color('success')
                ->requiresConfirmation()
                ->action(function (Collection $records): void {
                    $records->each(fn ($record) => $record->update(['status' => 'active']));
                })
                ->deselectRecordsAfterCompletion(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertNoViolations($violations);
});

it('detects missing deselectRecordsAfterCompletion with a multi-line closure action', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;
use Illuminate\Support\Collection;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('setActive')
                ->label('Set Active')
                ->color('success')
                ->action(function (Collection $records): void {
                    $records->each(fn ($record) => $record->update(['status' => 'active']));
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new BulkActionMissingDeselectRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('does not duplicate deselectRecordsAfterCompletion when fixing with closure action', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;
use Illuminate\Support\Collection;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('setActive')
                ->label('Set Active')
                ->action(function (Collection $records): void {
                    $records->each(fn ($record) => $record->update(['status' => 'active']));
                })
                ->deselectRecordsAfterCompletion(),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new BulkActionMissingDeselectRule, $code);

    expect($fixedCode)->toBe($code);
});

it('fixes bare BulkAction by adding deselectRecordsAfterCompletion', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Actions\BulkAction;

class TestResource
{
    public function table(): array
    {
        return [
            BulkAction::make('delete'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new BulkActionMissingDeselectRule, $code);

    expect($fixedCode)->toContain('->deselectRecordsAfterCompletion()');
});
