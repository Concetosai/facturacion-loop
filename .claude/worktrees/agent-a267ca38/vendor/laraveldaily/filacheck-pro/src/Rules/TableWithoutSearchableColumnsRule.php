<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\ResolvesClassBasename;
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

class TableWithoutSearchableColumnsRule implements ProvidesAgentFix, Rule
{
    use ReadsProConfig;
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    public function name(): string
    {
        return 'table-without-searchable-columns';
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

        if ($this->shouldSkipWidgets() && $this->isWidgetClass($context->code)) {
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

        if (! $this->hasTextColumns($firstArg)) {
            return [];
        }

        if ($this->columnsHaveSearchable($context->code, $node->getStartLine(), $node->getEndLine())) {
            return [];
        }

        return [
            new Violation(
                level: 'warning',
                message: 'Table has text columns but none are searchable.',
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Add `->searchable()` to key text columns like name or email to help users find records. See: ' . $this->filamentDocsUrl('tables/overview#making-columns-sortable-and-searchable'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        return [
            'instructions' => "Make at least one primary text column searchable so the table's global search works.",
            'next_steps' => [
                'Chain `->searchable()` on the most identifying text columns — typically `name`, `title`, or `email`.',
                'For multi-word search across several columns, keep `->searchable()` on each relevant column; Filament ORs them together in the query.',
                "If the column is a relation, use `->searchable(isIndividual: true)` or pass an array of dotted paths (`->searchable(['author.name'])`).",
                'Do not enable search on every column — prefer 2–3 high-signal fields for performance.',
            ],
            'docs' => $this->filamentDocsUrl('tables/overview#making-columns-sortable-and-searchable'),
        ];
    }

    private function hasTextColumns(Array_ $columns): bool
    {
        $textColumnTypes = ['TextColumn', 'TextInputColumn'];

        foreach ($columns->items as $item) {
            if ($item === null) {
                continue;
            }

            $expr = $item->value;

            while ($expr instanceof MethodCall) {
                $expr = $expr->var;
            }

            if ($expr instanceof StaticCall && $expr->class instanceof Name) {
                $basename = $this->classBasename($expr->class->toString());

                if (in_array($basename, $textColumnTypes)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function columnsHaveSearchable(string $code, int $startLine, int $endLine): bool
    {
        $lines = explode("\n", $code);
        $extractedLines = array_slice($lines, $startLine - 1, ($endLine - $startLine) + 1 + 20);
        $snippet = implode("\n", $extractedLines);

        // Strip single-line comments
        $snippet = preg_replace('#//.*$#m', '', $snippet);

        return (bool) preg_match('/->searchable\s*\(/', $snippet);
    }

    private function shouldSkipWidgets(): bool
    {
        return (bool) $this->proConfig('table-without-searchable-columns.skip_widgets', false);
    }

    private function isWidgetClass(string $code): bool
    {
        return (bool) preg_match('/class\s+\w+\s+extends\s+\w*Widget/', $code);
    }

}
