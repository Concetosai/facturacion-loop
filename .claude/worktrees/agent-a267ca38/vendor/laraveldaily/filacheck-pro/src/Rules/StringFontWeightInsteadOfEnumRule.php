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
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;

class StringFontWeightInsteadOfEnumRule implements FixableRule
{
    use AddsImport;
    use CalculatesLineNumbers;
    use ResolvesFilamentDocsUrl;

    private const VALID_WEIGHTS = [
        'thin' => 'Thin',
        'extralight' => 'ExtraLight',
        'light' => 'Light',
        'medium' => 'Medium',
        'semibold' => 'SemiBold',
        'bold' => 'Bold',
        'extrabold' => 'ExtraBold',
        'black' => 'Black',
    ];

    public function name(): string
    {
        return 'string-font-weight-instead-of-enum';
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

        if ($node->name->name !== 'weight') {
            return [];
        }

        if (count($node->args) === 0) {
            return [];
        }

        $firstArg = $node->args[0]->value;

        if (! $firstArg instanceof String_) {
            return [];
        }

        $weight = strtolower($firstArg->value);

        if (! isset(self::VALID_WEIGHTS[$weight])) {
            return [];
        }

        $enumCase = self::VALID_WEIGHTS[$weight];
        $replacement = "FontWeight::{$enumCase}";

        $startPos = $firstArg->getStartFilePos();
        $endPos = $firstArg->getEndFilePos() + 1;

        $violations = [
            new Violation(
                level: 'warning',
                message: 'String-based font weight is deprecated in favor of the FontWeight enum.',
                file: $context->file,
                line: $this->getLineFromPosition($context->code, $startPos),
                suggestion: "Use `FontWeight::{$enumCase}` instead of `'{$firstArg->value}'`. See: " . $this->filamentDocsUrl('infolists/text-entry#customizing-the-font-weight'),
                isFixable: true,
                startPos: $startPos,
                endPos: $endPos,
                replacement: $replacement,
            ),
        ];

        $importViolation = $this->buildImportViolation(
            'use Filament\Support\Enums\FontWeight;',
            $context,
        );

        if ($importViolation) {
            $violations[] = $importViolation;
        }

        return $violations;
    }
}
