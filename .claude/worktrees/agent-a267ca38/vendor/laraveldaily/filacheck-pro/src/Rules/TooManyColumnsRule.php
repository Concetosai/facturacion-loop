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
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;

class TooManyColumnsRule implements ProvidesAgentFix, Rule
{
    use ReadsProConfig;
    use ResolvesFilamentDocsUrl;

    /** @var array<string, array{column_count: int, max_columns: int}> */
    private array $violationContext = [];

    public function name(): string
    {
        return 'too-many-columns';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::Performance;
    }

    public function check(Node $node, Context $context): array
    {
        if (! $node instanceof MethodCall) {
            return [];
        }

        if (! $node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->name !== 'columns') {
            return [];
        }

        if (count($node->args) === 0) {
            return [];
        }

        $firstArg = $node->args[0]->value;

        if (! $firstArg instanceof Array_) {
            return [];
        }

        $visibleColumns = array_filter(
            $firstArg->items,
            fn ($item) => $item !== null && ! $this->isToggledHiddenByDefault($item->value),
        );
        $columnCount = count($visibleColumns);

        $maxColumns = $this->proConfig('too-many-columns.max_columns', 10);

        if ($columnCount <= $maxColumns) {
            return [];
        }

        $this->violationContext[$context->file.':'.$node->getStartLine()] = [
            'column_count' => $columnCount,
            'max_columns' => $maxColumns,
        ];

        return [
            new Violation(
                level: 'warning',
                message: "Table has {$columnCount} columns, which exceeds the recommended maximum of {$maxColumns}.",
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Consider reducing the number of visible columns or using toggleable(isToggledHiddenByDefault: true) for less important columns.',
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        $context = $this->violationContext[$violation->file.':'.$violation->line] ?? [
            'column_count' => 0,
            'max_columns' => 10,
        ];

        return [
            'instructions' => "Reduce the number of always-visible columns (currently {$context['column_count']}, max {$context['max_columns']}) so the table stays scannable.",
            'column_count' => $context['column_count'],
            'max_columns' => $context['max_columns'],
            'next_steps' => [
                'Pick the columns that are not essential for the default view and chain `->toggleable(isToggledHiddenByDefault: true)` on each — they stay available via the column toggle but do not render on first load.',
                'Remove columns that duplicate data shown elsewhere (e.g. ids when a readable name is present, timestamps when a `description` column includes them).',
                'If the page genuinely needs every column, raise the limit in `config/filacheck-pro.php` under `too-many-columns.max_columns` instead of hiding columns.',
            ],
            'docs' => $this->filamentDocsUrl('tables/columns/overview'),
        ];
    }

    private function isToggledHiddenByDefault(Node\Expr $expr): bool
    {
        $current = $expr;

        while ($current instanceof MethodCall) {
            if ($current->name instanceof Identifier && $current->name->name === 'toggleable') {
                foreach ($current->args as $index => $arg) {
                    $isHiddenByDefaultArg = ($arg->name instanceof Identifier && $arg->name->name === 'isToggledHiddenByDefault')
                        || ($arg->name === null && $index === 1);

                    if ($isHiddenByDefaultArg && $arg->value instanceof ConstFetch && strtolower($arg->value->name->toString()) === 'true') {
                        return true;
                    }
                }
            }

            $current = $current->var;
        }

        return false;
    }
}
