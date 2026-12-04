<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\ExtractsStatementSegment;
use Filacheck\Rules\Concerns\ResolvesClassBasename;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\FixableRule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

class BulkActionMissingDeselectRule implements FixableRule
{
    use ExtractsStatementSegment;
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    private const APPLICABLE_COMPONENTS = [
        'BulkAction',
    ];

    public function name(): string
    {
        return 'bulk-action-missing-deselect';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::BestPractices;
    }

    public function check(Node $node, Context $context): array
    {
        if (! $node instanceof StaticCall) {
            return [];
        }

        if (! $node->name instanceof Identifier || $node->name->name !== 'make') {
            return [];
        }

        if (! $node->class instanceof Name) {
            return [];
        }

        $className = $node->class->toString();
        $shortName = $this->classBasename($className);

        if (! in_array($shortName, self::APPLICABLE_COMPONENTS)) {
            return [];
        }

        if ($this->statementHasDeselectRecords($context->code, $node->getStartLine())) {
            return [];
        }

        $terminatorPos = $this->findStatementTerminatorPosition($context->code, $node->getStartFilePos());
        $indentation = $this->getChainIndentation($context->code, $node->getStartFilePos());
        $replacement = "\n{$indentation}->deselectRecordsAfterCompletion()";

        return [
            new Violation(
                level: 'warning',
                message: "{$shortName} is missing `deselectRecordsAfterCompletion()`. Selected rows will remain checked after the action runs.",
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Add `->deselectRecordsAfterCompletion()` to automatically clear the selection after the bulk action finishes, preventing accidental re-runs. See: ' . $this->filamentDocsUrl('tables/actions#deselecting-records-once-a-bulk-action-has-finished'),
                isFixable: $terminatorPos !== null,
                startPos: $terminatorPos,
                endPos: $terminatorPos,
                replacement: $terminatorPos !== null ? $replacement : null,
            ),
        ];
    }

    private function findStatementTerminatorPosition(string $code, int $startPos): ?int
    {
        $length = strlen($code);
        $depth = 0;

        for ($i = $startPos; $i < $length; $i++) {
            $char = $code[$i];

            // Skip single-quoted strings
            if ($char === "'") {
                $i++;
                while ($i < $length && $code[$i] !== "'") {
                    if ($code[$i] === '\\') {
                        $i++;
                    }
                    $i++;
                }

                continue;
            }

            // Skip double-quoted strings
            if ($char === '"') {
                $i++;
                while ($i < $length && $code[$i] !== '"') {
                    if ($code[$i] === '\\') {
                        $i++;
                    }
                    $i++;
                }

                continue;
            }

            if ($char === '(' || $char === '[' || $char === '{') {
                $depth++;
            } elseif ($char === ')' || $char === ']' || $char === '}') {
                $depth--;

                if ($depth < 0) {
                    return null;
                }
            } elseif ($depth === 0 && ($char === ',' || $char === ';')) {
                return $i;
            }
        }

        return null;
    }

    private function getChainIndentation(string $code, int $startPos): string
    {
        // Find the start of the line containing startPos
        $lineStart = $startPos;
        while ($lineStart > 0 && $code[$lineStart - 1] !== "\n") {
            $lineStart--;
        }

        // Extract leading whitespace
        $indentation = '';
        for ($i = $lineStart; $i < $startPos; $i++) {
            if ($code[$i] === ' ' || $code[$i] === "\t") {
                $indentation .= $code[$i];
            } else {
                break;
            }
        }

        return $indentation.'    ';
    }

    private function statementHasDeselectRecords(string $code, int $startLine): bool
    {
        $segment = $this->extractStatementSegment($code, $startLine);

        return (bool) preg_match('/->deselectRecordsAfterCompletion\s*\(/', $segment);
    }

}
