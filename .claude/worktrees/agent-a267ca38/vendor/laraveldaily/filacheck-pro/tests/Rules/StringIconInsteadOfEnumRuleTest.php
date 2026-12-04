<?php

use FilacheckPro\Rules\StringIconInsteadOfEnumRule;

it('detects string heroicon usage', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon('heroicon-o-pencil'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
    $this->assertViolationContains('Heroicon enum', $violations);
});

it('passes when Heroicon enum is used', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(Heroicon::OutlinedPencil),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertNoViolations($violations);
});

it('ignores non-heroicon strings', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon('custom-icon'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertNoViolations($violations);
});

it('detects various heroicon variants', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('a')->icon('heroicon-o-trash'),
            Action::make('b')->icon('heroicon-star'),
            Action::make('c')->icon('heroicon-heart'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(4, $violations);
});

it('suggests correct enum case', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon('heroicon-o-pencil-square'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
    expect($violations[0]->suggestion)->toContain('OutlinedPencilSquare');
});

it('marks violations as fixable', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')->icon('heroicon-o-pencil'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationIsFixable($violations);
});

it('fixes string icon to enum and adds import', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')->icon('heroicon-o-pencil'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->icon(Heroicon::OutlinedPencil)');
    expect($fixedCode)->not->toContain("'heroicon-o-pencil'");
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
});

it('fixes multi-word icon names correctly', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')->icon('heroicon-o-pencil-square'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->icon(Heroicon::OutlinedPencilSquare)');
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
});

it('fixes non-outlined heroicon strings', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')->icon('heroicon-flag'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->icon(Heroicon::Flag)');
    expect($fixedCode)->not->toContain("'heroicon-flag'");
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
});

it('fixes heroicon-m variant by stripping the variant prefix', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')->icon('heroicon-m-arrow-trending-up'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->icon(Heroicon::ArrowTrendingUp)');
    expect($fixedCode)->not->toContain("'heroicon-m-arrow-trending-up'");
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
});

it('fixes heroicon-s variant by stripping the variant prefix', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')->icon('heroicon-s-star'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->icon(Heroicon::Star)');
    expect($fixedCode)->not->toContain("'heroicon-s-star'");
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
});

it('does not duplicate import when already present', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')->icon('heroicon-o-pencil'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->icon(Heroicon::OutlinedPencil)');
    expect(substr_count($fixedCode, 'use Filament\Support\Icons\Heroicon;'))->toBe(1);
});

it('adds import only once for multiple icon fixes', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('a')->icon('heroicon-o-pencil'),
            Action::make('b')->icon('heroicon-star'),
            Action::make('c')->icon('heroicon-heart'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('->icon(Heroicon::OutlinedPencil)');
    expect($fixedCode)->toContain('->icon(Heroicon::Star)');
    expect($fixedCode)->toContain('->icon(Heroicon::Heart)');
    expect(substr_count($fixedCode, 'use Filament\Support\Icons\Heroicon;'))->toBe(1);
});

it('detects heroicons in arrow function match', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn (string $state): string => match ($state) {
                    'pending' => 'heroicon-o-clock',
                    'accepted' => 'heroicon-o-check',
                    default => 'heroicon-o-question-mark-circle',
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    // 3 string violations + 1 return type violation + 1 import violation = 5
    $this->assertViolationCount(5, $violations);
});

it('fixes all arms and return type in arrow function match', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn (string $state): string => match ($state) {
                    'pending' => 'heroicon-o-clock',
                    'accepted' => 'heroicon-o-check',
                    default => 'heroicon-o-question-mark-circle',
                }),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedClock');
    expect($fixedCode)->toContain('Heroicon::OutlinedCheck');
    expect($fixedCode)->toContain('Heroicon::OutlinedQuestionMarkCircle');
    expect($fixedCode)->toContain('): Heroicon =>');
    expect($fixedCode)->not->toContain("'heroicon-");
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
});

it('fixes only heroicon arms and keeps string return type when mixed', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn (string $state): string => match ($state) {
                    'pending' => 'heroicon-o-clock',
                    'accepted' => 'custom-icon',
                    default => 'heroicon-o-question-mark-circle',
                }),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedClock');
    expect($fixedCode)->toContain("'custom-icon'");
    expect($fixedCode)->toContain('Heroicon::OutlinedQuestionMarkCircle');
    expect($fixedCode)->toContain('): string =>');
});

it('does not add return type when arrow function has none', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn ($state) => match ($state) {
                    'pending' => 'heroicon-o-clock',
                    default => 'heroicon-o-check',
                }),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedClock');
    expect($fixedCode)->toContain('Heroicon::OutlinedCheck');
    expect($fixedCode)->toContain('fn ($state) =>');
});

it('keeps string return type when match arm has non-string body', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn (string $state): string => match ($state) {
                    'pending' => 'heroicon-o-clock',
                    default => $this->getIcon(),
                }),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedClock');
    expect($fixedCode)->toContain('): string =>');
});

it('replaces heroicon strings in arrow function ternary', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn (string $state): string => $state === 'active'
                    ? 'heroicon-o-check'
                    : 'heroicon-o-x-mark'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedCheck');
    expect($fixedCode)->toContain('Heroicon::OutlinedXMark');
    // Ternary is not a match, so return type stays string
    expect($fixedCode)->toContain('): string =>');
});

it('reports zero violations when match arms already use enum', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn (string $state): Heroicon => match ($state) {
                    'pending' => Heroicon::OutlinedClock,
                    'accepted' => Heroicon::OutlinedCheck,
                    default => Heroicon::OutlinedQuestionMarkCircle,
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertNoViolations($violations);
});

it('handles all heroicon variants in closure match arms', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(fn (string $state): string => match ($state) {
                    'a' => 'heroicon-o-trash',
                    'b' => 'heroicon-star',
                    default => 'heroicon-heart',
                }),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedTrash');
    expect($fixedCode)->toContain('Heroicon::Star');
    expect($fixedCode)->toContain('Heroicon::Heart');
    expect($fixedCode)->toContain('): Heroicon =>');
});

it('handles closure with return match statement', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->icon(function (string $state): string {
                    return match ($state) {
                        'pending' => 'heroicon-o-clock',
                        'accepted' => 'heroicon-o-check',
                        default => 'heroicon-o-question-mark-circle',
                    };
                }),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedClock');
    expect($fixedCode)->toContain('Heroicon::OutlinedCheck');
    expect($fixedCode)->toContain('Heroicon::OutlinedQuestionMarkCircle');
    expect($fixedCode)->toContain('): Heroicon {');
    expect($fixedCode)->not->toContain("'heroicon-");
});

it('does not duplicate import with direct and closure icons', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('a')->icon('heroicon-o-pencil'),
            Action::make('b')
                ->icon(fn (string $state): string => match ($state) {
                    'pending' => 'heroicon-o-clock',
                    default => 'heroicon-o-check',
                }),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::OutlinedPencil');
    expect($fixedCode)->toContain('Heroicon::OutlinedClock');
    expect($fixedCode)->toContain('Heroicon::OutlinedCheck');
    expect(substr_count($fixedCode, 'use Filament\Support\Icons\Heroicon;'))->toBe(1);
});

it('detects string heroicon usage in icon method variants', function (string $method) {
    $code = <<<PHP
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->{$method}('heroicon-o-pencil'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
    $this->assertViolationContains('Heroicon enum', $violations);
})->with(['icon', 'descriptionIcon', 'trueIcon', 'falseIcon', 'prefixIcon', 'suffixIcon']);

it('fixes string icon to enum in icon method variants', function (string $method) {
    $code = <<<PHP
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->{$method}('heroicon-o-pencil'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain("->{$method}(Heroicon::OutlinedPencil)");
    expect($fixedCode)->not->toContain("'heroicon-o-pencil'");
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
})->with(['icon', 'descriptionIcon', 'trueIcon', 'falseIcon', 'prefixIcon', 'suffixIcon']);

it('detects heroicons in closure passed to icon method variants', function (string $method) {
    $code = <<<PHP
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        return [
            Action::make('edit')
                ->{$method}(fn (string \$state): string => match (\$state) {
                    'pending' => 'heroicon-o-clock',
                    default => 'heroicon-o-check',
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    // 2 string violations + 1 return type violation + 1 import violation = 4
    $this->assertViolationCount(4, $violations);
})->with(['icon', 'descriptionIcon', 'trueIcon', 'falseIcon', 'prefixIcon', 'suffixIcon']);

it('detects heroicon string in variable assignment', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function getIcon(): string
    {
        $icon = 'heroicon-o-pencil';

        return $icon;
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
    $this->assertViolationContains('Heroicon enum', $violations);
});

it('fixes heroicon string in variable assignment', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function getIcon(): string
    {
        $icon = 'heroicon-o-pencil';

        return $icon;
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('$icon = Heroicon::OutlinedPencil;');
    expect($fixedCode)->not->toContain("'heroicon-o-pencil'");
    expect($fixedCode)->toContain('use Filament\Support\Icons\Heroicon;');
});

it('detects heroicon strings in standalone ternary expression', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function getIcon(bool $isActive): string
    {
        $icon = $isActive
            ? 'heroicon-m-arrow-trending-up'
            : 'heroicon-m-arrow-trending-down';

        return $icon;
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(3, $violations);
});

it('fixes heroicon strings in standalone ternary expression', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function getIcon(bool $isActive): string
    {
        $icon = $isActive
            ? 'heroicon-m-arrow-trending-up'
            : 'heroicon-m-arrow-trending-down';

        return $icon;
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('Heroicon::ArrowTrendingUp');
    expect($fixedCode)->toContain('Heroicon::ArrowTrendingDown');
    expect($fixedCode)->not->toContain("'heroicon-");
    expect(substr_count($fixedCode, 'use Filament\Support\Icons\Heroicon;'))->toBe(1);
});

it('detects heroicon strings in array values', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public const ICONS = [
        'edit' => 'heroicon-o-pencil',
        'delete' => 'heroicon-o-trash',
    ];
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(3, $violations);
});

it('detects heroicon string in return statement', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function getIcon(): string
    {
        return 'heroicon-o-pencil';
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertViolationCount(2, $violations);
});

it('detects heroicon strings in both variable assignment and icon method', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;

class TestResource
{
    public function actions(): array
    {
        $defaultIcon = 'heroicon-o-star';

        return [
            Action::make('edit')
                ->icon('heroicon-o-pencil'),
        ];
    }
}
PHP;

    $fixedCode = $this->scanAndFix(new StringIconInsteadOfEnumRule, $code);

    expect($fixedCode)->toContain('$defaultIcon = Heroicon::OutlinedStar;');
    expect($fixedCode)->toContain('->icon(Heroicon::OutlinedPencil)');
    expect(substr_count($fixedCode, 'use Filament\Support\Icons\Heroicon;'))->toBe(1);
});

it('ignores non-heroicon strings in variable assignments', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function getData(): string
    {
        $name = 'some-random-string';
        $heroLike = 'hero-icon-not-quite';

        return $name;
    }
}
PHP;

    $violations = $this->scanCode(new StringIconInsteadOfEnumRule, $code);

    $this->assertNoViolations($violations);
});
