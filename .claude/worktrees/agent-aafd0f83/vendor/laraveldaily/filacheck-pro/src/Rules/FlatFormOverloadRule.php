<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Rules\Rule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use FilacheckPro\Concerns\ReadsProConfig;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

class FlatFormOverloadRule implements ProvidesAgentFix, Rule
{
    use ReadsProConfig;
    use ResolvesFilamentDocsUrl;

    private const LAYOUT_COMPONENTS = ['Section', 'Fieldset', 'Tabs', 'Tab', 'Split', 'Grid', 'Group', 'Wizard'];

    /** @var array<string, array{field_count: int, max_fields: int}> */
    private array $violationContext = [];

    public function name(): string
    {
        return 'flat-form-overload';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::UxSuggestions;
    }

    public function check(Node $node, Context $context): array
    {
        if (! $node instanceof MethodCall) {
            return [];
        }

        if (! $node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->name !== 'schema') {
            return [];
        }

        if ($this->isSchemaOnLayoutComponent($node)) {
            return [];
        }

        if (count($node->args) === 0) {
            return [];
        }

        $firstArg = $node->args[0]->value;

        if (! $firstArg instanceof Array_) {
            return [];
        }

        $items = array_filter($firstArg->items, fn ($item) => $item !== null);
        $fieldCount = count($items);

        $maxFields = $this->proConfig('flat-form-overload.max_fields', 8);

        if ($fieldCount <= $maxFields) {
            return [];
        }

        foreach ($items as $item) {
            if ($this->isLayoutComponent($item->value)) {
                return [];
            }
        }

        $this->violationContext[$context->file.':'.$node->getStartLine()] = [
            'field_count' => $fieldCount,
            'max_fields' => $maxFields,
        ];

        return [
            new Violation(
                level: 'warning',
                message: "Form schema has {$fieldCount} fields without any layout grouping.",
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Consider organizing fields into Sections, Tabs, or Fieldsets to reduce cognitive load. See: ' . $this->filamentDocsUrl('schemas/layouts'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        $context = $this->violationContext[$violation->file.':'.$violation->line] ?? [
            'field_count' => 0,
            'max_fields' => 8,
        ];

        return [
            'instructions' => "Group the {$context['field_count']}-field form into layout components (currently exceeds max {$context['max_fields']}) so users can parse it quickly.",
            'field_count' => $context['field_count'],
            'max_fields' => $context['max_fields'],
            'next_steps' => [
                "Wrap logically related fields in `Section::make('Label')->schema([...])`. Two or three sections (e.g. 'Details', 'Address', 'Metadata') usually restores scannability.",
                "For multi-step flows (registration, checkout) use `Wizard::make([Wizard\\Step::make('Step')->schema([...])])` instead of sections.",
                "For parallel categories (e.g. 'Basic' vs 'Advanced') use `Tabs::make('Form')->tabs([Tabs\\Tab::make('Basic')->schema([...]), ...])`.",
                'If grouping is not feasible because fields truly are flat, raise `flat-form-overload.max_fields` in `config/filacheck-pro.php`.',
            ],
            'docs' => $this->filamentDocsUrl('schemas/layouts'),
        ];
    }

    private function isSchemaOnLayoutComponent(MethodCall $node): bool
    {
        $current = $node->var;

        while ($current instanceof MethodCall) {
            $current = $current->var;
        }

        if (! $current instanceof StaticCall) {
            return false;
        }

        if (! $current->class instanceof Name) {
            return false;
        }

        $className = $current->class->toString();
        $parts = explode('\\', $className);
        $shortName = end($parts);

        return in_array($shortName, self::LAYOUT_COMPONENTS);
    }

    private function isLayoutComponent(Node\Expr $expr): bool
    {
        while ($expr instanceof MethodCall) {
            $expr = $expr->var;
        }

        if (! $expr instanceof StaticCall) {
            return false;
        }

        if (! $expr->class instanceof Name) {
            return false;
        }

        $className = $expr->class->toString();
        $parts = explode('\\', $className);
        $shortName = end($parts);

        return in_array($shortName, self::LAYOUT_COMPONENTS);
    }
}
