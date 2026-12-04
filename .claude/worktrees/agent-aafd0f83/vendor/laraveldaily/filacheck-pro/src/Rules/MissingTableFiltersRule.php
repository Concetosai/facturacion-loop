<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\ResolvesClassBasename;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Rules\Rule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

class MissingTableFiltersRule implements ProvidesAgentFix, Rule
{
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    private const FILTERABLE_COLUMNS = [
        'IconColumn',
        'BooleanColumn',
        'SelectColumn',
        'BadgeColumn',
    ];

    public function name(): string
    {
        return 'missing-table-filters';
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

        if (count($firstArg->items) === 0) {
            return [];
        }

        if (! $this->hasFilterableColumns($firstArg)) {
            return [];
        }

        if ($this->codeHasFilters($context->code, $node->getStartLine())) {
            return [];
        }

        return [
            new Violation(
                level: 'warning',
                message: 'Table has filterable columns (boolean, badge, icon) but no filters are defined.',
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Add `->filters([...])` with SelectFilter or TernaryFilter for columns like status, type, or boolean fields. See: ' . $this->filamentDocsUrl('tables/filters/overview'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        return [
            'instructions' => 'Add table filters for the boolean/badge/status columns you already render so users can narrow the result set.',
            'next_steps' => [
                'Add `->filters([...])` to the table definition (sibling to `->columns([...])`).',
                "For each filterable column pick the matching filter type: boolean columns → `TernaryFilter::make('is_active')`; status/select columns → `SelectFilter::make('status')->options(Status::class)`; badge columns that map to enums → `SelectFilter::make('type')->options(fn () => Type::options())`.",
                'Keep the filter list short — 3–5 filters max — and lean on `->toggle()` for quick boolean filters.',
            ],
            'docs' => $this->filamentDocsUrl('tables/filters/overview'),
        ];
    }

    private function hasFilterableColumns(Array_ $columns): bool
    {
        foreach ($columns->items as $item) {
            if ($item === null) {
                continue;
            }

            $expr = $item->value;

            if ($this->hasBadgeInChain($expr)) {
                return true;
            }

            $current = $expr;

            while ($current instanceof MethodCall) {
                $current = $current->var;
            }

            if (! $current instanceof StaticCall) {
                continue;
            }

            if (! $current->class instanceof Name) {
                continue;
            }

            $className = $current->class->toString();
            $shortName = $this->classBasename($className);

            if (in_array($shortName, self::FILTERABLE_COLUMNS)) {
                return true;
            }
        }

        return false;
    }

    private function hasBadgeInChain(Node\Expr $expr): bool
    {
        $current = $expr;

        while ($current instanceof MethodCall) {
            if ($current->name instanceof Identifier && $current->name->name === 'badge') {
                return true;
            }

            $current = $current->var;
        }

        return false;
    }

    private function codeHasFilters(string $code, int $startLine): bool
    {
        $lines = explode("\n", $code);
        $searchStart = max(0, $startLine - 30);
        $searchEnd = min(count($lines), $startLine + 100);

        $segment = implode("\n", array_slice($lines, $searchStart, $searchEnd - $searchStart));

        $segment = preg_replace('/\/\/.*$/m', '', $segment);

        return (bool) preg_match('/->filters\s*\(\s*\[/', $segment);
    }

}
