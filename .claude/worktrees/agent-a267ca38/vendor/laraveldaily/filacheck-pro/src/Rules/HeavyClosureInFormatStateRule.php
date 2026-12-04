<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\CalculatesLineNumbers;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Rules\Rule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;

class HeavyClosureInFormatStateRule implements ProvidesAgentFix, Rule
{
    use CalculatesLineNumbers;
    use ResolvesFilamentDocsUrl;

    private const EXPENSIVE_STATIC_METHODS = [
        'find', 'findOrFail', 'findOr', 'findMany',
        'where', 'firstWhere', 'firstOrNew', 'firstOrCreate',
        'query', 'all',
        'table', 'select', 'insert', 'update', 'delete',
    ];

    public function name(): string
    {
        return 'heavy-closure-in-format-state';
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

        if (! $node->name instanceof Identifier || $node->name->name !== 'formatStateUsing') {
            return [];
        }

        if (count($node->args) === 0) {
            return [];
        }

        $firstArg = $node->args[0]->value;

        if (! $firstArg instanceof Closure && ! $firstArg instanceof ArrowFunction) {
            return [];
        }

        if (! $this->containsExpensiveOperation($firstArg)) {
            return [];
        }

        return [
            new Violation(
                level: 'warning',
                message: '`formatStateUsing()` closure contains a database query or expensive operation. This runs per-row and causes N+1 issues.',
                file: $context->file,
                line: $this->getLineFromPosition($context->code, $node->name->getStartFilePos()),
                suggestion: 'Move the query outside the closure, use eager loading, or preload data before rendering.',
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        return [
            'instructions' => 'Eliminate the per-row database call inside `formatStateUsing()` so the table does not trigger a query for every row.',
            'next_steps' => [
                "Identify the model or relationship the closure is reaching for. If it already exists as a relation, use a dotted column name (e.g. `TextColumn::make('author.name')`) and drop the closure entirely.",
                "If the value is computed from a relation, eager-load it once via the table's `modifyQueryUsing(fn (Builder \$q) => \$q->with('author'))` or add the relation to the model's `\$with`.",
                'If the value comes from an unrelated model, preload a keyed collection before the closure (e.g. inside `getTableQuery()` or a memoised accessor) and look up by id instead of querying.',
                'Do not call `Model::find()`, `where()`, `query()`, `all()`, or any Eloquent/DB helper from inside the closure — it runs per visible row.',
            ],
            'docs' => $this->filamentDocsUrl('forms/advanced#injecting-the-current-state'),
        ];
    }

    private function containsExpensiveOperation(ArrowFunction|Closure $closure): bool
    {
        if ($closure instanceof ArrowFunction) {
            return $this->nodeContainsExpensiveOperation($closure->expr);
        }

        foreach ($closure->stmts as $stmt) {
            if ($this->nodeContainsExpensiveOperation($stmt)) {
                return true;
            }
        }

        return false;
    }

    private function nodeContainsExpensiveOperation(Node $node): bool
    {
        if ($node instanceof StaticCall) {
            if ($node->name instanceof Identifier
                && in_array($node->name->name, self::EXPENSIVE_STATIC_METHODS, true)) {
                return true;
            }
        }

        foreach ($node->getSubNodeNames() as $name) {
            $subNode = $node->$name;

            if ($subNode instanceof Node) {
                if ($this->nodeContainsExpensiveOperation($subNode)) {
                    return true;
                }
            }

            if (is_array($subNode)) {
                foreach ($subNode as $item) {
                    if ($item instanceof Node && $this->nodeContainsExpensiveOperation($item)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
