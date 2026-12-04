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

class LargeOptionListSearchableRule implements ProvidesAgentFix, Rule
{
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    private const MIN_OPTIONS_FOR_SEARCHABLE = 10;

    private const APPLICABLE_COMPONENTS = [
        'Select',
        'CheckboxList',
        'Radio',
    ];

    /** @var array<string, array{component: string, option_count: int}> */
    private array $violationContext = [];

    public function name(): string
    {
        return 'large-option-list-searchable';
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

        if ($node->name->name !== 'options') {
            return [];
        }

        if (count($node->args) === 0) {
            return [];
        }

        $firstArg = $node->args[0]->value;

        if (! $firstArg instanceof Array_) {
            return [];
        }

        $optionCount = count($firstArg->items);

        if ($optionCount < self::MIN_OPTIONS_FOR_SEARCHABLE) {
            return [];
        }

        $component = $this->getComponentName($node);

        if ($component === null) {
            return [];
        }

        if ($this->chainHasSearchable($context->code, $node->getStartLine(), $node->getEndLine())) {
            return [];
        }

        $this->violationContext[$context->file.':'.$node->getStartLine()] = [
            'component' => $component,
            'option_count' => $optionCount,
        ];

        return [
            new Violation(
                level: 'warning',
                message: "{$component} has {$optionCount} options but is missing `searchable()`.",
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Add `->searchable()` to help users find options quickly in large lists. See: ' . $this->filamentDocsUrl('forms/select#searching-options'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        $context = $this->violationContext[$violation->file.':'.$violation->line] ?? [
            'component' => 'Select',
            'option_count' => 0,
        ];

        return [
            'instructions' => "Make the {$context['component']}'s {$context['option_count']}-option list navigable by enabling search.",
            'component' => $context['component'],
            'option_count' => $context['option_count'],
            'next_steps' => [
                'Chain `->searchable()` on the component.',
                "If the option list is actually backed by a model, swap the static array for `->relationship('name', 'title')` so Filament can search the DB directly instead of loading every option.",
                'For very large sets (>200 options), pair `->searchable()` with `->getSearchResultsUsing(fn (string $search) => ...)` to drive search via a query instead of in-memory filtering.',
                'Consider `->preload()` only when the full set is small enough to comfortably load on page open.',
            ],
            'docs' => $this->filamentDocsUrl('forms/select#searching-options'),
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
        $shortName = $this->classBasename($className);

        if (in_array($shortName, self::APPLICABLE_COMPONENTS)) {
            return $shortName;
        }

        return null;
    }

    private function chainHasSearchable(string $code, int $startLine, int $endLine): bool
    {
        $lines = explode("\n", $code);
        $searchStart = max(0, $startLine - 10);
        $searchEnd = min(count($lines), $endLine + 10);

        $segment = implode("\n", array_slice($lines, $searchStart, $searchEnd - $searchStart));

        $segment = preg_replace('/\/\/.*$/m', '', $segment);

        return (bool) preg_match('/->searchable\s*\(/', $segment);
    }

}
