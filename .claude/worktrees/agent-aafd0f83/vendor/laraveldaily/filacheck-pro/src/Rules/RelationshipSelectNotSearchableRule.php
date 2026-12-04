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

class RelationshipSelectNotSearchableRule implements ProvidesAgentFix, Rule
{
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    public function name(): string
    {
        return 'relationship-select-not-searchable';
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

        if ($node->name->name !== 'relationship') {
            return [];
        }

        $component = $this->getComponentName($node);

        if ($component === null) {
            return [];
        }

        if ($this->chainHasSearchable($context->code, $node->getStartLine(), $node->getEndLine())) {
            return [];
        }

        return [
            new Violation(
                level: 'warning',
                message: 'Relationship Select is missing `searchable()`. Large datasets will be hard to navigate.',
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Add `->searchable()` to allow users to search through relationship options. See: ' . $this->filamentDocsUrl('forms/select#searching-options'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        return [
            'instructions' => 'Enable search on this relationship `Select` so users can find records without paginating through the entire relation.',
            'next_steps' => [
                'Chain `->searchable()` on the `Select`.',
                'If the relation is small and cached well, also chain `->preload()` so options appear instantly once the field is focused.',
                'For relations you do not want to load in full, rely on `->searchable()` alone — Filament will query the relation when the user types.',
                "If you need to search across multiple columns, pass an array: `->searchable(['name', 'email'])`.",
            ],
            'docs' => $this->filamentDocsUrl('forms/select#searching-relationship-options'),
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

        if ($shortName === 'Select') {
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
