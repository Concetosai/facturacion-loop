<?php

namespace FilacheckPro\Tests;

use Filacheck\Fixer\CodeFixer;
use Filacheck\Rules\BladeRule;
use Filacheck\Rules\Rule;
use Filacheck\Scanner\ResourceScanner;
use Filacheck\Support\Violation;
use PHPUnit\Framework\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Scan PHP code with a specific rule and return violations.
     *
     * @return Violation[]
     */
    protected function scanCode(Rule $rule, string $code): array
    {
        $tempDir = sys_get_temp_dir().'/filacheck-test-'.uniqid('', true).'-'.getmypid();
        mkdir($tempDir, 0755, true);

        $tempFile = $tempDir.'/TestResource.php';
        file_put_contents($tempFile, $code);

        $scanner = new ResourceScanner;
        $scanner->addRule($rule);

        $violations = $scanner->scan($tempDir);

        unlink($tempFile);
        rmdir($tempDir);

        return $violations;
    }

    /**
     * Scan PHP code with a specific rule and apply fixes, returning the fixed code.
     */
    protected function scanAndFix(Rule $rule, string $code): string
    {
        $tempDir = sys_get_temp_dir().'/filacheck-test-'.uniqid('', true).'-'.getmypid();
        mkdir($tempDir, 0755, true);

        $tempFile = $tempDir.'/TestResource.php';
        file_put_contents($tempFile, $code);

        $scanner = new ResourceScanner;
        $scanner->addRule($rule);

        $violations = $scanner->scan($tempDir);

        $fixer = new CodeFixer;
        $fixer->fix($violations);

        $fixedCode = file_get_contents($tempFile);

        unlink($tempFile);
        rmdir($tempDir);

        return $fixedCode;
    }

    protected function assertNoViolations(array $violations): void
    {
        $this->assertCount(0, $violations, 'Expected no violations but found: '.print_r($violations, true));
    }

    protected function assertViolationCount(int $expected, array $violations): void
    {
        $this->assertCount($expected, $violations, 'Violation count mismatch. Found: '.print_r($violations, true));
    }

    protected function assertViolationMessage(string $expected, array $violations): void
    {
        $messages = array_map(fn (Violation $v) => $v->message, $violations);
        $this->assertTrue(
            in_array($expected, $messages),
            "Expected violation message '{$expected}' not found. Messages: ".implode(', ', $messages)
        );
    }

    protected function assertViolationContains(string $substring, array $violations): void
    {
        $found = false;
        foreach ($violations as $violation) {
            if (str_contains($violation->message, $substring)) {
                $found = true;
                break;
            }
        }

        $messages = array_map(fn (Violation $v) => $v->message, $violations);
        $this->assertTrue(
            $found,
            "No violation message contains '{$substring}'. Messages: ".implode(', ', $messages)
        );
    }

    /**
     * Scan a Blade file with a specific BladeRule and return violations.
     *
     * @param  array{themeCss?: bool, viteTheme?: bool, panels?: array<string, string>, withArtisan?: bool}  $options
     * @return Violation[]
     */
    protected function scanBladeFile(BladeRule $rule, string $bladeContent, array $options = []): array
    {
        $basePath = sys_get_temp_dir().'/filacheck-blade-test-'.uniqid();
        $bladeDir = $basePath.'/resources/views/filament';
        mkdir($bladeDir, 0755, true);

        $bladeFile = $bladeDir.'/test.blade.php';
        file_put_contents($bladeFile, $bladeContent);

        if (! empty($options['themeCss'])) {
            $cssDir = $basePath.'/resources/css/filament';
            mkdir($cssDir, 0755, true);
            file_put_contents($cssDir.'/theme.css', '@tailwind base;');
        }

        if (! empty($options['viteTheme'])) {
            $providerDir = $basePath.'/app/Providers/Filament';
            mkdir($providerDir, 0755, true);
            file_put_contents($providerDir.'/AdminPanelProvider.php', '<?php $panel->viteTheme("resources/css/filament/admin/theme.css");');
        }

        if (! empty($options['panels'])) {
            $providerDir = $basePath.'/app/Providers/Filament';
            if (! is_dir($providerDir)) {
                mkdir($providerDir, 0755, true);
            }
            foreach ($options['panels'] as $name => $id) {
                file_put_contents(
                    $providerDir.'/'.$name.'.php',
                    "<?php\nclass {$name} {\n    public function panel(\$panel) {\n        return \$panel->id('{$id}');\n    }\n}\n"
                );
            }
        }

        if (! empty($options['withArtisan'])) {
            file_put_contents($basePath.'/artisan', "#!/usr/bin/env php\n<?php\n");
        }

        $scanner = new ResourceScanner;
        $scanner->addRule($rule);

        $violations = $scanner->scanBladeFiles($bladeDir, $basePath);

        $this->deleteDirectory($basePath);

        return $violations;
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($dir);
    }

    /**
     * Scan a project with multiple files and a composer.json for cross-file analysis.
     *
     * @param  array<string, string>  $files  Map of relative paths to file contents
     * @param  string  $scanDir  Relative directory to scan (e.g., 'app/Models')
     * @param  array<string, string|string[]>|null  $psr4  Custom PSR-4 autoload mappings
     * @return Violation[]
     */
    protected function scanProject(Rule $rule, array $files, string $scanDir = 'app/Models', ?array $psr4 = null): array
    {
        $basePath = sys_get_temp_dir().'/filacheck-test-'.uniqid('', true).'-'.getmypid();

        $autoload = $psr4 ?? ['App\\' => 'app/'];
        $composerJson = json_encode(['autoload' => ['psr-4' => $autoload]]);
        mkdir($basePath, 0755, true);
        file_put_contents($basePath.'/composer.json', $composerJson);

        foreach ($files as $relativePath => $code) {
            $fullPath = $basePath.'/'.$relativePath;
            $dir = dirname($fullPath);

            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            file_put_contents($fullPath, $code);
        }

        $scanner = new ResourceScanner;
        $scanner->addRule($rule);

        $violations = $scanner->scan($basePath.'/'.$scanDir, $basePath);

        $this->deleteDirectory($basePath);

        return $violations;
    }

    protected function assertViolationIsFixable(array $violations): void
    {
        foreach ($violations as $violation) {
            $this->assertTrue(
                $violation->isFixable,
                "Violation '{$violation->message}' is not marked as fixable"
            );
        }
    }
}
