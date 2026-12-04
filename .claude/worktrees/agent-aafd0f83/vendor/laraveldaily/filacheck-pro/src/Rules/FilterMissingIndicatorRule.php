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
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

class FilterMissingIndicatorRule implements ProvidesAgentFix, Rule
{
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    public function name(): string
    {
        return 'filter-missing-indicator';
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

        $component = $this->getComponentName($node);

        if ($component !== 'Filter') {
            return [];
        }

        if ($this->chainHasIndicator($context->code, $node->getStartLine(), $node->getEndLine())) {
            return [];
        }

        return [
            new Violation(
                level: 'warning',
                message: 'Custom filter has a schema but no active indicator. Active filters won\'t show a badge.',
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Add `->indicateUsing()` to show which filters are active. See: ' . $this->filamentDocsUrl('tables/filters/custom#active-indicators'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        return [
            'instructions' => 'Expose an active indicator for this custom `Filter` so users can see — and dismiss — the applied filter from the table header.',
            'next_steps' => [
                'Add `->indicateUsing(function (array $data): array { ... })` that returns an array of `Indicator::make(...)` instances when the filter is active and `[]` when it is not.',
                'For single-value filters, `return $data[\'value\'] ? [Indicator::make("Label: {$data[\'value\']}")] : [];` is usually enough.',
                'Use `Indicator::make(...)->removeField(\'value\')` so the user can clear the indicator directly from the header.',
            ],
            'docs' => $this->filamentDocsUrl('tables/filters/custom#active-indicators'),
        ];
    }

    private function getComponentName(MethodCall $node): ?string
    {
        $current = $node->var;

        while ($current instanceof MethodCall) {
            $current = $current->var;
        }

        if (! $current instanceof StaticCall) {
            return null;
        }

        if (! $current->class instanceof Name) {
            return null;
        }

        $className = $current->class->toString();

        return $this->classBasename($className);
    }

    private function chainHasIndicator(string $code, int $startLine, int $endLine): bool
    {
        $lines = explode("\n", $code);
        $searchStart = max(0, $startLine - 10);
        $searchEnd = min(count($lines), $endLine + 10);
        $segment = implode("\n", array_slice($lines, $searchStart, $searchEnd - $searchStart));
        $segment = preg_replace('/\/\/.*$/m', '', $segment);

        return (bool) preg_match('/->indicateUsing\s*\(/', $segment)
            || (bool) preg_match('/->indicator\s*\(/', $segment);
    }
}
