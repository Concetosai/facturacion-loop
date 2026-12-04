<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\CalculatesLineNumbers;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\FixableRule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;

class UnnecessaryUniqueIgnoreRecordRule implements FixableRule
{
    use CalculatesLineNumbers;
    use ResolvesFilamentDocsUrl;

    public function name(): string
    {
        return 'unnecessary-unique-ignore-record';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::BestPractices;
    }

    public function check(Node $node, Context $context): array
    {
        if (! $node instanceof MethodCall) {
            return [];
        }

        if (! $node->name instanceof Identifier) {
            return [];
        }

        if ($node->name->name !== 'unique') {
            return [];
        }

        $ignoreRecordArg = $this->findIgnoreRecordArg($node->args);

        if ($ignoreRecordArg === null) {
            return [];
        }

        $replacement = $this->buildReplacementArgs($node->args, $context->code);

        return [
            new Violation(
                level: 'warning',
                message: 'The `ignoreRecord: true` parameter is now the default in Filament v4.',
                file: $context->file,
                line: $this->getLineFromPosition($context->code, $node->name->getStartFilePos()),
                suggestion: 'Remove `ignoreRecord: true` as it\'s the default behavior. See: ' . $this->filamentDocsUrl('forms/validation#unique'),
                isFixable: true,
                startPos: $node->name->getStartFilePos(),
                endPos: $node->getEndFilePos() + 1,
                replacement: $replacement,
            ),
        ];
    }

    /**
     * @param  Arg[]  $args
     */
    private function findIgnoreRecordArg(array $args): ?Arg
    {
        foreach ($args as $arg) {
            if (! $arg->name instanceof Identifier) {
                continue;
            }

            if ($arg->name->name !== 'ignoreRecord') {
                continue;
            }

            if (! $arg->value instanceof ConstFetch) {
                continue;
            }

            if (strtolower($arg->value->name->toString()) === 'true') {
                return $arg;
            }
        }

        return null;
    }

    /**
     * @param  Arg[]  $args
     */
    private function buildReplacementArgs(array $args, string $code): string
    {
        $remainingArgs = [];

        foreach ($args as $arg) {
            if ($arg->name instanceof Identifier && $arg->name->name === 'ignoreRecord') {
                continue;
            }

            $argCode = substr($code, $arg->getStartFilePos(), $arg->getEndFilePos() - $arg->getStartFilePos() + 1);
            $remainingArgs[] = $argCode;
        }

        return 'unique('.implode(', ', $remainingArgs).')';
    }
}
