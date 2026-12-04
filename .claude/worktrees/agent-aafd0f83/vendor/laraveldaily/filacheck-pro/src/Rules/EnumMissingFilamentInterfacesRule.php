<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\ResolvesClassBasename;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\ExtraPathRule;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use FilacheckPro\Concerns\ReadsProConfig;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

class EnumMissingFilamentInterfacesRule implements ExtraPathRule, ProvidesAgentFix
{
    use ReadsProConfig;
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    /** @var array<string, array{enum_class: string, missing_interfaces: string[]}> */
    private array $violationContext = [];

    private const INTERFACE_MAP = [
        'HasLabel' => 'Filament\Support\Contracts\HasLabel',
        'HasColor' => 'Filament\Support\Contracts\HasColor',
        'HasIcon' => 'Filament\Support\Contracts\HasIcon',
        'HasDescription' => 'Filament\Support\Contracts\HasDescription',
    ];

    private const BUILTIN_CASTS = [
        'string', 'integer', 'int', 'float', 'double', 'real',
        'boolean', 'bool', 'object', 'array', 'json', 'collection',
        'date', 'datetime', 'immutable_date', 'immutable_datetime',
        'timestamp', 'encrypted', 'encrypted:array', 'encrypted:collection',
        'encrypted:object', 'hashed', 'decimal',
    ];

    private ?array $psr4Mappings = null;

    private array $enumCache = [];

    public function name(): string
    {
        return 'enum-missing-filament-interfaces';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::BestPractices;
    }

    public function extraScanPaths(): array
    {
        return ['app/Models'];
    }

    public function check(Node $node, Context $context): array
    {
        if (! $node instanceof Class_) {
            return [];
        }

        if (! $this->isEloquentModel($node)) {
            return [];
        }

        $useMap = $this->extractUseMap($context->code);
        $namespace = $this->extractNamespace($context->code);
        $enumClasses = $this->extractEnumClasses($node, $useMap, $namespace);

        if (empty($enumClasses)) {
            return [];
        }

        $violations = [];

        foreach (array_unique($enumClasses) as $enumClass) {
            $filePath = $this->resolveClassFilePath($enumClass, $context->basePath);

            if ($filePath === null) {
                continue;
            }

            $missingInterfaces = $this->checkEnumInterfaces($filePath, $enumClass);

            if (! empty($missingInterfaces)) {
                $shortEnumName = $this->classBasename($enumClass);
                $missingList = implode(', ', $missingInterfaces);

                $this->violationContext[$context->file.':'.$node->getStartLine().':'.$enumClass] = [
                    'enum_class' => $enumClass,
                    'missing_interfaces' => $missingInterfaces,
                ];

                $violations[] = new Violation(
                    level: 'warning',
                    message: "Enum `{$shortEnumName}` is missing Filament interface(s): {$missingList}.",
                    file: $context->file,
                    line: $node->getStartLine(),
                    suggestion: "Add `implements {$missingList}` to the `{$shortEnumName}` enum and implement the required method(s). See: " . $this->filamentDocsUrl('advanced/enums'),
                );
            }
        }

        return $violations;
    }

    public function agentFix(Violation $violation): mixed
    {
        $context = $this->findContextForViolation($violation);

        $missing = $context['missing_interfaces'] ?? [];
        $enumClass = $context['enum_class'] ?? $this->extractEnumFromMessage($violation->message);
        $shortEnumName = $enumClass !== null ? $this->classBasename($enumClass) : 'Enum';

        $perInterfaceGuides = [
            'HasLabel' => "HasLabel → Add `implements HasLabel` and `public function getLabel(): string` returning a human-readable string per case (use `match (\$this) { ... }` over all cases).",
            'HasColor' => "HasColor → Add `implements HasColor` and `public function getColor(): string | array | null` returning a Filament color token (`'success'`, `'danger'`, etc.) per case.",
            'HasIcon' => "HasIcon → Add `implements HasIcon` and `public function getIcon(): ?string` returning a Heroicon enum case per enum case.",
            'HasDescription' => "HasDescription → Add `implements HasDescription` and `public function getDescription(): ?string` per case.",
        ];

        $nextSteps = [];

        foreach ($missing as $interface) {
            if (isset($perInterfaceGuides[$interface])) {
                $nextSteps[] = $perInterfaceGuides[$interface];
            }
        }

        $nextSteps[] = 'When implementing several contracts, combine them on one class line: `implements HasLabel, HasColor`. Import each contract from `Filament\\Support\\Contracts\\...`.';

        return [
            'instructions' => "Implement the missing Filament contract(s) on the `{$shortEnumName}` enum so Filament renders its label/color/icon correctly.",
            'enum_class' => $enumClass,
            'missing_interfaces' => $missing,
            'next_steps' => $nextSteps,
            'docs' => $this->filamentDocsUrl('advanced/enums'),
        ];
    }

    /**
     * @return array{enum_class: string, missing_interfaces: string[]}|null
     */
    private function findContextForViolation(Violation $violation): ?array
    {
        $prefix = $violation->file.':'.$violation->line.':';

        foreach ($this->violationContext as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                return $value;
            }
        }

        return null;
    }

    private function extractEnumFromMessage(string $message): ?string
    {
        if (preg_match('/Enum `([^`]+)`/', $message, $m)) {
            return $m[1];
        }

        return null;
    }

    private function isEloquentModel(Class_ $class): bool
    {
        if ($class->extends === null) {
            return false;
        }

        $parentClass = $class->extends->toString();

        return $parentClass === 'Illuminate\Database\Eloquent\Model'
            || str_ends_with($parentClass, '\Model');
    }

    /**
     * @return string[]
     */
    private function extractEnumClasses(Class_ $class, array $useMap, ?string $namespace): array
    {
        $enums = [];

        foreach ($class->stmts as $stmt) {
            if ($stmt instanceof Property) {
                foreach ($stmt->props as $prop) {
                    if ($prop->name->name === 'casts' && $prop->default instanceof Node\Expr\Array_) {
                        $enums = array_merge($enums, $this->extractEnumsFromArray($prop->default, $useMap, $namespace));
                    }
                }
            }

            if ($stmt instanceof ClassMethod && $stmt->name->name === 'casts' && $stmt->stmts !== null) {
                foreach ($stmt->stmts as $methodStmt) {
                    if ($methodStmt instanceof Return_ && $methodStmt->expr instanceof Node\Expr\Array_) {
                        $enums = array_merge($enums, $this->extractEnumsFromArray($methodStmt->expr, $useMap, $namespace));
                    }
                }
            }
        }

        return $enums;
    }

    /**
     * @return string[]
     */
    private function extractEnumsFromArray(Node\Expr\Array_ $array, array $useMap, ?string $namespace): array
    {
        $enums = [];

        foreach ($array->items as $item) {
            if (! $item instanceof ArrayItem) {
                continue;
            }

            $className = $this->extractClassName($item->value, $useMap, $namespace);

            if ($className !== null) {
                $enums[] = $className;
            }
        }

        return $enums;
    }

    private function extractClassName(Node\Expr $expr, array $useMap, ?string $namespace): ?string
    {
        if ($expr instanceof ClassConstFetch
            && $expr->name instanceof Identifier
            && $expr->name->name === 'class'
            && $expr->class instanceof Name
        ) {
            $className = $expr->class->toString();

            if ($this->isBuiltinCast($className)) {
                return null;
            }

            return $this->resolveClassName($className, $useMap, $namespace);
        }

        if ($expr instanceof String_) {
            $value = $expr->value;

            if ($this->isBuiltinCast($value)) {
                return null;
            }

            if (str_contains($value, '\\')) {
                return $value;
            }

            return null;
        }

        return null;
    }

    private function resolveClassName(string $className, array $useMap, ?string $namespace): string
    {
        // Already fully qualified
        if (str_contains($className, '\\')) {
            return $className;
        }

        // Check use statements
        if (isset($useMap[$className])) {
            return $useMap[$className];
        }

        // Fall back to same namespace
        if ($namespace !== null) {
            return $namespace.'\\'.$className;
        }

        return $className;
    }

    /**
     * @return array<string, string>
     */
    private function extractUseMap(string $code): array
    {
        $map = [];

        if (preg_match_all('/^use\s+([^\s;]+)\s*;/m', $code, $matches)) {
            foreach ($matches[1] as $fqcn) {
                $parts = explode('\\', $fqcn);
                $shortName = end($parts);
                $map[$shortName] = $fqcn;
            }
        }

        return $map;
    }

    private function extractNamespace(string $code): ?string
    {
        if (preg_match('/^namespace\s+([^\s;]+)\s*;/m', $code, $match)) {
            return $match[1];
        }

        return null;
    }

    private function isBuiltinCast(string $value): bool
    {
        return in_array(strtolower($value), self::BUILTIN_CASTS, true);
    }

    private function resolveClassFilePath(string $className, ?string $basePath): ?string
    {
        if ($basePath === null) {
            return null;
        }

        $mappings = $this->getPsr4Mappings($basePath);

        foreach ($mappings as $namespace => $directories) {
            $namespace = rtrim($namespace, '\\').'\\';

            if (str_starts_with($className, $namespace)) {
                $relativeClass = substr($className, strlen($namespace));
                $relativePath = str_replace('\\', '/', $relativeClass).'.php';

                foreach ($directories as $dir) {
                    $dir = rtrim($dir, '/');
                    $filePath = $basePath.'/'.$dir.'/'.$relativePath;

                    if (file_exists($filePath)) {
                        return $filePath;
                    }
                }
            }
        }

        return null;
    }

    private function getPsr4Mappings(?string $basePath): array
    {
        if ($this->psr4Mappings !== null) {
            return $this->psr4Mappings;
        }

        if ($basePath === null) {
            $this->psr4Mappings = [];

            return [];
        }

        $composerJsonPath = $basePath.'/composer.json';

        if (! file_exists($composerJsonPath)) {
            $this->psr4Mappings = [];

            return [];
        }

        $composerData = json_decode(file_get_contents($composerJsonPath), true);

        if (! $composerData) {
            $this->psr4Mappings = [];

            return [];
        }

        $psr4 = $composerData['autoload']['psr-4'] ?? [];
        $mappings = [];

        foreach ($psr4 as $namespace => $directory) {
            $mappings[$namespace] = is_array($directory) ? $directory : [$directory];
        }

        $this->psr4Mappings = $mappings;

        return $mappings;
    }

    /**
     * @return string[]
     */
    private function checkEnumInterfaces(string $enumFilePath, string $enumClassName): array
    {
        if (isset($this->enumCache[$enumClassName])) {
            return $this->enumCache[$enumClassName];
        }

        $code = file_get_contents($enumFilePath);
        $parser = (new ParserFactory)->createForNewestSupportedVersion();

        try {
            $ast = $parser->parse($code);
        } catch (\Throwable) {
            $this->enumCache[$enumClassName] = [];

            return [];
        }

        if ($ast === null) {
            $this->enumCache[$enumClassName] = [];

            return [];
        }

        $traverser = new NodeTraverser;
        $traverser->addVisitor(new NameResolver);
        $ast = $traverser->traverse($ast);

        $enumNode = $this->findEnumNode($ast);

        if ($enumNode === null) {
            $this->enumCache[$enumClassName] = [];

            return [];
        }

        $missingInterfaces = $this->findMissingInterfaces($enumNode);
        $this->enumCache[$enumClassName] = $missingInterfaces;

        return $missingInterfaces;
    }

    private function findEnumNode(array $ast): ?Enum_
    {
        foreach ($ast as $node) {
            if ($node instanceof Namespace_) {
                foreach ($node->stmts as $stmt) {
                    if ($stmt instanceof Enum_) {
                        return $stmt;
                    }
                }
            }

            if ($node instanceof Enum_) {
                return $node;
            }
        }

        return null;
    }

    /**
     * @return string[]
     */
    private function findMissingInterfaces(Enum_ $enum): array
    {
        $requiredInterfaces = $this->getRequiredInterfaces();
        $implementedFqcns = [];

        foreach ($enum->implements as $interface) {
            $implementedFqcns[] = $interface->toString();
        }

        $missing = [];

        foreach ($requiredInterfaces as $shortName) {
            $fqcn = self::INTERFACE_MAP[$shortName] ?? null;

            if ($fqcn === null) {
                continue;
            }

            if (! in_array($fqcn, $implementedFqcns, true)) {
                $missing[] = $shortName;
            }
        }

        return $missing;
    }

    /**
     * @return string[]
     */
    private function getRequiredInterfaces(): array
    {
        return $this->proConfig('enum-missing-filament-interfaces.required_interfaces', ['HasLabel']);
    }

}
