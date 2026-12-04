<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\CalculatesLineNumbers;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\FixableRule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;

class StatsWidgetPollingNotDisabledRule implements FixableRule
{
    use CalculatesLineNumbers;
    use ResolvesFilamentDocsUrl;

    public function name(): string
    {
        return 'stats-widget-polling-not-disabled';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::Performance;
    }

    public function check(Node $node, Context $context): array
    {
        if (! $node instanceof Class_) {
            return [];
        }

        if (! $node->extends) {
            return [];
        }

        $parentClass = $node->extends->getLast();

        if ($parentClass !== 'StatsOverviewWidget') {
            return [];
        }

        if ($this->hasPollingIntervalNull($node)) {
            return [];
        }

        $insertPos = $this->findInsertPosition($context->code, $node);
        $indentation = $this->getClassBodyIndentation($context->code, $node);
        $replacement = "\n{$indentation}protected ?string \$pollingInterval = null;\n";

        return [
            new Violation(
                level: 'warning',
                message: 'StatsOverviewWidget polls every 5 seconds by default, which can hammer your server with unnecessary requests.',
                file: $context->file,
                line: $this->getLineFromPosition($context->code, $node->getStartFilePos()),
                suggestion: 'Add `protected ?string $pollingInterval = null;` to disable automatic polling, or set it to a longer interval. See: ' . $this->filamentDocsUrl('widgets/stats-overview#live-updating-stats-polling'),
                isFixable: $insertPos !== null,
                startPos: $insertPos,
                endPos: $insertPos,
                replacement: $insertPos !== null ? $replacement : null,
            ),
        ];
    }

    private function findInsertPosition(string $code, Class_ $class): ?int
    {
        $startPos = $class->getStartFilePos();
        $length = strlen($code);

        for ($i = $startPos; $i < $length; $i++) {
            if ($code[$i] === '{') {
                return $i + 1;
            }
        }

        return null;
    }

    private function getClassBodyIndentation(string $code, Class_ $class): string
    {
        if (empty($class->stmts)) {
            return '    ';
        }

        $firstStmtPos = $class->stmts[0]->getStartFilePos();
        $lineStart = $firstStmtPos;

        while ($lineStart > 0 && $code[$lineStart - 1] !== "\n") {
            $lineStart--;
        }

        $indentation = '';
        for ($i = $lineStart; $i < $firstStmtPos; $i++) {
            if ($code[$i] === ' ' || $code[$i] === "\t") {
                $indentation .= $code[$i];
            } else {
                break;
            }
        }

        return $indentation;
    }

    private function hasPollingIntervalNull(Class_ $class): bool
    {
        foreach ($class->stmts as $stmt) {
            if (! $stmt instanceof Property) {
                continue;
            }

            foreach ($stmt->props as $prop) {
                if ($prop->name->name !== 'pollingInterval') {
                    continue;
                }

                if ($prop->default instanceof ConstFetch
                    && $prop->default->name->getLast() === 'null') {
                    return true;
                }

                return false;
            }
        }

        return false;
    }
}
