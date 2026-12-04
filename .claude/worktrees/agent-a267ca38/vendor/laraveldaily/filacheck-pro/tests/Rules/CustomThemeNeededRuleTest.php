<?php

use Filacheck\Support\Violation;
use FilacheckPro\Rules\CustomThemeNeededRule;

function customThemeAgentFixFixture(array $panelProviders): string
{
    $base = sys_get_temp_dir() . '/filacheck-agentfix-' . uniqid('', true);
    mkdir($base . '/resources/views/filament', 0755, true);
    file_put_contents($base . '/composer.json', '{}');

    if ($panelProviders !== []) {
        mkdir($base . '/app/Providers/Filament', 0755, true);
        foreach ($panelProviders as $name => $id) {
            file_put_contents(
                $base . '/app/Providers/Filament/' . $name . '.php',
                "<?php\nclass {$name} {\n    public function panel(\$panel) {\n        return \$panel->id('{$id}');\n    }\n}\n"
            );
        }
    }

    return $base;
}

function customThemeAgentFixCleanup(string $base): void
{
    if (! is_dir($base)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($items as $item) {
        if ($item->isDir()) {
            rmdir($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }

    rmdir($base);
}

it('detects blade file with tailwind classes and no theme configured', function () {
    $blade = '<div class="bg-blue-500 text-white p-4">Hello</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('Tailwind CSS classes', $violations);
});

it('passes when theme css directory exists', function () {
    $blade = '<div class="bg-blue-500 text-white p-4">Hello</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade, ['themeCss' => true]);

    $this->assertNoViolations($violations);
});

it('passes when viteTheme is found in panel provider', function () {
    $blade = '<div class="bg-blue-500 text-white p-4">Hello</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade, ['viteTheme' => true]);

    $this->assertNoViolations($violations);
});

it('passes when blade file has no tailwind classes', function () {
    $blade = '<div><h1>Hello World</h1><p>Some plain HTML content</p></div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertNoViolations($violations);
});

it('passes when blade file uses only non-tailwind classes', function () {
    $blade = '<div class="container"><span class="active highlight">Content</span></div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertNoViolations($violations);
});

it('detects color utilities with shades', function () {
    $blade = '<div class="text-red-700">Error</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);
});

it('detects spacing utilities', function () {
    $blade = '<div class="mt-2 px-8">Spaced</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);
});

it('detects responsive prefixes', function () {
    $blade = '<div class="sm:flex md:hidden">Responsive</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);
});

it('detects arbitrary values', function () {
    $blade = '<div class="w-[200px] bg-[#ff0000]">Custom</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);
});

it('detects layout and sizing patterns', function () {
    $blade = '<div class="w-full h-screen max-w-lg">Layout</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);
});

it('detects grid and flex patterns', function () {
    $blade = '<div class="grid-cols-3 col-span-2">Grid</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);
});

it('emits a fixable violation with a ready-to-run artisan command when exactly one panel is detected', function () {
    $blade = '<div class="bg-blue-500 p-4">Hello</div>';

    $violations = $this->scanBladeFile(
        new CustomThemeNeededRule,
        $blade,
        ['panels' => ['AdminPanelProvider' => 'admin']]
    );

    $this->assertViolationCount(1, $violations);

    $violation = $violations[0];

    expect($violation->isFixable)->toBeTrue();
    expect($violation->fixCommand)->toBe('php artisan make:filament-theme admin --no-interaction');
    expect($violation->fixCommandCwd)->toBeString();
    expect($violation->fixCommandCwd)->not->toBeEmpty();
});

it('emits a non-fixable violation when no panels are detected', function () {
    $blade = '<div class="bg-blue-500 p-4">Hello</div>';

    $violations = $this->scanBladeFile(new CustomThemeNeededRule, $blade);

    $this->assertViolationCount(1, $violations);

    $violation = $violations[0];

    expect($violation->isFixable)->toBeFalse();
    expect($violation->fixCommand)->toBeNull();
    expect($violation->fixCommandCwd)->toBeNull();
});

it('emits a non-fixable violation when multiple panels are detected', function () {
    $blade = '<div class="bg-blue-500 p-4">Hello</div>';

    $violations = $this->scanBladeFile(
        new CustomThemeNeededRule,
        $blade,
        ['panels' => [
            'AdminPanelProvider' => 'admin',
            'AppPanelProvider' => 'app',
        ]]
    );

    $this->assertViolationCount(1, $violations);

    $violation = $violations[0];

    expect($violation->isFixable)->toBeFalse();
    expect($violation->fixCommand)->toBeNull();
    expect($violation->fixCommandCwd)->toBeNull();
});

it('agentFix discovers a single panel and emits one ready-to-run command', function () {
    $base = customThemeAgentFixFixture(['AdminPanelProvider' => 'admin']);

    $violation = new Violation(
        level: 'warning',
        message: 'Blade file uses Tailwind CSS classes but no custom Filament theme is configured.',
        file: $base . '/resources/views/filament/widget.blade.php',
        line: 1,
        rule: 'custom-theme-needed',
    );

    $fix = (new CustomThemeNeededRule)->agentFix($violation);

    customThemeAgentFixCleanup($base);

    expect($fix['panels_detected'])->toBe(['admin']);
    expect($fix['commands'])->toBe([
        'php artisan make:filament-theme admin --no-interaction',
    ]);
    expect($fix['next_steps'])->toBeArray();
    expect($fix['next_steps'][0])->toContain('admin');
    expect($fix['docs'])->toContain('styling/overview');
});

it('agentFix lists all detected panels alphabetically when there are multiple', function () {
    $base = customThemeAgentFixFixture([
        'TenantPanelProvider' => 'tenant',
        'AdminPanelProvider' => 'admin',
        'AppPanelProvider' => 'app',
    ]);

    $violation = new Violation(
        level: 'warning',
        message: 'Blade file uses Tailwind CSS classes but no custom Filament theme is configured.',
        file: $base . '/resources/views/filament/widget.blade.php',
        line: 1,
        rule: 'custom-theme-needed',
    );

    $fix = (new CustomThemeNeededRule)->agentFix($violation);

    customThemeAgentFixCleanup($base);

    expect($fix['panels_detected'])->toBe(['admin', 'app', 'tenant']);
    expect($fix['commands'])->toBe([
        'php artisan make:filament-theme admin --no-interaction',
        'php artisan make:filament-theme app --no-interaction',
        'php artisan make:filament-theme tenant --no-interaction',
    ]);
    expect($fix['next_steps'][0])->toContain('Multiple panels detected');
});

it('agentFix falls back to investigation instructions when no panels are detected', function () {
    $base = customThemeAgentFixFixture([]);

    $violation = new Violation(
        level: 'warning',
        message: 'Blade file uses Tailwind CSS classes but no custom Filament theme is configured.',
        file: $base . '/resources/views/filament/widget.blade.php',
        line: 1,
        rule: 'custom-theme-needed',
    );

    $fix = (new CustomThemeNeededRule)->agentFix($violation);

    customThemeAgentFixCleanup($base);

    expect($fix['panels_detected'])->toBe([]);
    expect($fix['commands'])->toBe([]);
    expect($fix['next_steps'][0])->toContain('Could not detect any panel providers');
});
