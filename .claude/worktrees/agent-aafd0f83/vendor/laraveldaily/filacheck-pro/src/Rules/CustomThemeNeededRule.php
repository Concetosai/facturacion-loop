<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\BladeRule;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\FixableRule;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class CustomThemeNeededRule implements BladeRule, FixableRule, ProvidesAgentFix
{
    use ResolvesFilamentDocsUrl;

    private ?bool $themeExists = null;

    private ?string $basePath = null;

    /** @var array<string, string[]> */
    private array $panelIdsCache = [];

    public function name(): string
    {
        return 'custom-theme-needed';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::BestPractices;
    }

    public function check(Node $node, Context $context): array
    {
        return [];
    }

    public function checkBlade(Context $context): array
    {
        // Remember the project root the scanner is using so agentFix() can
        // discover panel providers from disk later, even though it only
        // receives a Violation (no Context).
        if ($context->basePath !== null) {
            $this->basePath = $context->basePath;
        }

        if ($this->hasCustomTheme($context->basePath)) {
            return [];
        }

        if (! $this->containsTailwindClasses($context->code)) {
            return [];
        }

        // We can only auto-fix when exactly one panel is detected — with zero
        // we have no id to feed make:filament-theme, and with multiple we
        // can't guess which panel renders this Blade view. In both ambiguous
        // cases the violation falls back to the agent-fix description, which
        // already explains how to disambiguate.
        $panels = $context->basePath !== null
            ? $this->discoverPanelIds($context->basePath)
            : [];

        $isFixable = false;
        $fixCommand = null;
        $fixCommandCwd = null;

        if (count($panels) === 1 && $context->basePath !== null) {
            $isFixable = true;
            $fixCommand = "php artisan make:filament-theme {$panels[0]} --no-interaction";
            $fixCommandCwd = $context->basePath;
        }

        return [
            new Violation(
                level: 'warning',
                message: 'Blade file uses Tailwind CSS classes but no custom Filament theme is configured.',
                file: $context->file,
                line: 1,
                suggestion: 'Run `php artisan make:filament-theme` and compile your assets. See: ' . $this->filamentDocsUrl('styling/overview#creating-a-custom-theme'),
                isFixable: $isFixable,
                fixCommand: $fixCommand,
                fixCommandCwd: $fixCommandCwd,
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        $basePath = $this->basePath
            ?? $this->discoverProjectRoot($violation->file)
            ?? (getcwd() ?: null);

        $panels = $basePath !== null ? $this->discoverPanelIds($basePath) : [];

        $base = [
            'instructions' => 'Create a custom Filament theme so the Tailwind classes used in this Blade file get compiled into Filament\'s stylesheet.',
            'panels_detected' => $panels,
            'commands' => array_map(
                fn (string $id) => "php artisan make:filament-theme {$id} --no-interaction",
                $panels
            ),
            'next_steps' => $this->buildNextSteps($panels),
            'docs' => $this->filamentDocsUrl('styling/overview#creating-a-custom-theme'),
        ];

        return $base;
    }

    /**
     * @param  string[]  $panels
     * @return string[]
     */
    private function buildNextSteps(array $panels): array
    {
        if ($panels === []) {
            return [
                'Could not detect any panel providers under app/Providers/Filament. Locate the Panel class that renders this view (look for `->id(\'...\')` in your panel providers), then run `php artisan make:filament-theme <panelId> --no-interaction` substituting the actual id.',
                'The command scaffolds the theme css, registers it via `->viteTheme(...)` in the matching panel provider, and builds the assets in one shot.',
            ];
        }

        if (count($panels) === 1) {
            $id = $panels[0];

            return [
                "Run the command above. It scaffolds the theme css for the `{$id}` panel, wires `->viteTheme(...)` into the panel provider, and builds the assets in one shot — no further action needed.",
            ];
        }

        return [
            'Multiple panels detected. Determine which panel(s) actually render this Blade view — check the view\'s path (e.g. `resources/views/filament/<panelId>/...`) and the panel registrations in the providers under app/Providers/Filament.',
            'Run the matching `make:filament-theme <panelId> --no-interaction` command(s) for each panel that needs the theme. Each command scaffolds and builds independently for one panel.',
        ];
    }

    /**
     * Walk up from a file path until a composer.json is found, treating
     * that directory as the project root. Used as a fallback when the
     * scanner-supplied basePath isn't available (e.g. unit tests calling
     * agentFix() directly).
     */
    private function discoverProjectRoot(string $filePath): ?string
    {
        $dir = is_file($filePath) || is_dir($filePath)
            ? (is_dir($filePath) ? $filePath : dirname($filePath))
            : dirname($filePath);

        $previous = null;

        while ($dir !== $previous && $dir !== '' && $dir !== DIRECTORY_SEPARATOR) {
            if (is_file($dir . '/composer.json')) {
                return $dir;
            }
            $previous = $dir;
            $dir = dirname($dir);
        }

        return null;
    }

    /**
     * Discover Filament panel IDs by scanning PHP files under
     * app/Providers/Filament for `->id('xxx')` calls. Cached per basePath.
     *
     * @return string[] Sorted, deduplicated list of panel IDs.
     */
    private function discoverPanelIds(string $basePath): array
    {
        if (isset($this->panelIdsCache[$basePath])) {
            return $this->panelIdsCache[$basePath];
        }

        $providersDir = $basePath . '/app/Providers/Filament';

        if (! is_dir($providersDir)) {
            return $this->panelIdsCache[$basePath] = [];
        }

        $ids = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($providersDir)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = (string) file_get_contents($file->getPathname());

            if (preg_match('/->id\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $contents, $m)) {
                $ids[] = $m[1];
            }
        }

        $ids = array_values(array_unique($ids));
        sort($ids);

        return $this->panelIdsCache[$basePath] = $ids;
    }

    private function hasCustomTheme(?string $basePath): bool
    {
        if ($this->themeExists !== null) {
            return $this->themeExists;
        }

        if ($basePath === null) {
            $this->themeExists = false;

            return false;
        }

        // Check for CSS files in resources/css/filament/
        $cssDir = $basePath.'/resources/css/filament';
        if (is_dir($cssDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($cssDir)
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'css') {
                    $this->themeExists = true;

                    return true;
                }
            }
        }

        // Check for ->viteTheme( in panel providers
        $providersDir = $basePath.'/app/Providers/Filament';
        if (is_dir($providersDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($providersDir)
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $contents = file_get_contents($file->getPathname());
                    if (str_contains($contents, '->viteTheme(')) {
                        $this->themeExists = true;

                        return true;
                    }
                }
            }
        }

        $this->themeExists = false;

        return false;
    }

    private function containsTailwindClasses(string $code): bool
    {
        $patterns = [
            // Color utilities with shades: bg-blue-500, text-red-700, border-green-300
            '/\b(?:bg|text|border|ring|shadow|accent|outline|decoration|divide|from|via|to)-(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)-\d{2,3}\b/',

            // Spacing with numbers: p-4, mt-2, gap-6, px-8, space-x-4
            '/\b(?:p|px|py|pt|pr|pb|pl|m|mx|my|mt|mr|mb|ml|gap|gap-x|gap-y|space-x|space-y|inset|top|right|bottom|left)-\d+\b/',

            // Responsive prefixes: sm:flex, md:hidden, lg:grid, xl:block, 2xl:flex
            '/\b(?:sm|md|lg|xl|2xl):[\w-]+/',

            // Arbitrary values: w-[200px], bg-[#ff0000], text-[14px]
            '/\b[\w-]+\[[\w#%,.]+\]/',

            // Layout/sizing patterns: w-full, h-screen, max-w-lg, min-h-full
            '/\b(?:w|h|min-w|min-h|max-w|max-h)-(?:full|screen|auto|min|max|fit|xs|sm|md|lg|xl|2xl|3xl|4xl|5xl|6xl|7xl|prose)\b/',

            // Grid/flex patterns: grid-cols-3, col-span-2, row-span-2, flex-col
            '/\b(?:grid-cols|col-span|row-span|flex-col|flex-row|basis)-\d+\b/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $code)) {
                return true;
            }
        }

        return false;
    }
}
