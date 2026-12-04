<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\CalculatesLineNumbers;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\FixableRule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use Filacheck\Rules\Concerns\AddsImport;
use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Return_;

class StringIconInsteadOfEnumRule implements FixableRule
{
    use AddsImport;
    use CalculatesLineNumbers;
    use ResolvesFilamentDocsUrl;

    private const ICON_METHODS = ['icon', 'descriptionIcon', 'trueIcon', 'falseIcon', 'prefixIcon', 'suffixIcon'];

    public function name(): string
    {
        return 'string-icon-instead-of-enum';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::BestPractices;
    }

    public function check(Node $node, Context $context): array
    {
        if ($node instanceof String_) {
            return $this->handleHeroiconString($node, $context);
        }

        if ($node instanceof MethodCall) {
            return $this->handleMethodCallReturnType($node, $context);
        }

        return [];
    }

    /**
     * @return Violation[]
     */
    private function handleHeroiconString(String_ $stringNode, Context $context): array
    {
        if (! str_starts_with($stringNode->value, 'heroicon-')) {
            return [];
        }

        $enumCase = $this->convertToEnumCase($stringNode->value);
        $replacement = "Heroicon::{$enumCase}";

        $startPos = $stringNode->getStartFilePos();
        $endPos = $stringNode->getEndFilePos() + 1;

        $violations = [
            new Violation(
                level: 'warning',
                message: 'String icons are deprecated in favor of the Heroicon enum.',
                file: $context->file,
                line: $this->getLineFromPosition($context->code, $startPos),
                suggestion: "Use `Heroicon::{$enumCase}` instead of `'{$stringNode->value}'`. See: " . $this->filamentDocsUrl('styling/icons'),
                isFixable: true,
                startPos: $startPos,
                endPos: $endPos,
                replacement: $replacement,
            ),
        ];

        $importViolation = $this->buildImportViolation(
            'use Filament\Support\Icons\Heroicon;',
            $context,
        );

        if ($importViolation) {
            $violations[] = $importViolation;
        }

        return $violations;
    }

    /**
     * @return Violation[]
     */
    private function handleMethodCallReturnType(MethodCall $node, Context $context): array
    {
        if (! $node->name instanceof Identifier) {
            return [];
        }

        if (! in_array($node->name->name, self::ICON_METHODS, true)) {
            return [];
        }

        if (count($node->args) === 0) {
            return [];
        }

        $firstArg = $node->args[0]->value;

        if (! $firstArg instanceof ArrowFunction && ! $firstArg instanceof Closure) {
            return [];
        }

        if (! $this->shouldChangeReturnType($firstArg)) {
            return [];
        }

        $returnType = $firstArg->returnType;

        return [
            new Violation(
                level: 'warning',
                message: 'Return type should be Heroicon instead of string.',
                file: $context->file,
                line: $this->getLineFromPosition($context->code, $returnType->getStartFilePos()),
                isFixable: true,
                startPos: $returnType->getStartFilePos(),
                endPos: $returnType->getEndFilePos() + 1,
                replacement: 'Heroicon',
            ),
        ];
    }

    private function shouldChangeReturnType(ArrowFunction|Closure $closure): bool
    {
        if (! $closure->returnType instanceof Identifier || $closure->returnType->name !== 'string') {
            return false;
        }

        if ($closure instanceof ArrowFunction) {
            return $closure->expr instanceof Match_ && $this->allMatchArmsAreHeroicons($closure->expr);
        }

        if (count($closure->stmts) !== 1 || ! $closure->stmts[0] instanceof Return_) {
            return false;
        }

        $returnExpr = $closure->stmts[0]->expr;

        return $returnExpr instanceof Match_ && $this->allMatchArmsAreHeroicons($returnExpr);
    }

    private function allMatchArmsAreHeroicons(Match_ $match): bool
    {
        if ($match->arms === []) {
            return false;
        }

        foreach ($match->arms as $arm) {
            if (! $arm->body instanceof String_ || ! str_starts_with($arm->body->value, 'heroicon-')) {
                return false;
            }
        }

        return true;
    }

    private function convertToEnumCase(string $iconString): string
    {
        $prefix = '';

        if (preg_match('/^heroicon-o-(.+)$/', $iconString, $matches)) {
            $prefix = 'Outlined';
            $name = $matches[1];
        } elseif (preg_match('/^heroicon-[a-z]-(.+)$/', $iconString, $matches)) {
            $name = $matches[1];
        } else {
            $name = preg_replace('/^heroicon-/', '', $iconString);
        }

        $words = explode('-', $name);

        return $prefix . implode('', array_map('ucfirst', $words));
    }
}
