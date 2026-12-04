<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\CalculatesLineNumbers;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\FixableRule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;

class DeprecatedNotificationActionNamespaceRule implements FixableRule
{
    use CalculatesLineNumbers;
    use ResolvesFilamentDocsUrl;

    private const OLD_NAMESPACE = 'Filament\Notifications\Actions\Action';
    private const NEW_NAMESPACE = 'Filament\Actions\Action';

    public function name(): string
    {
        return 'deprecated-notification-action-namespace';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::BestPractices;
    }

    public function check(Node $node, Context $context): array
    {
        if (! $node instanceof Use_) {
            return [];
        }

        $violations = [];

        foreach ($node->uses as $use) {
            if (! $use instanceof UseItem) {
                continue;
            }

            if ($use->name->toString() !== self::OLD_NAMESPACE) {
                continue;
            }

            $startPos = $use->name->getStartFilePos();
            $endPos = $use->name->getEndFilePos() + 1;

            $violations[] = new Violation(
                level: 'warning',
                message: 'Notification-specific Action namespace is deprecated. Use the consolidated Filament\Actions\Action namespace instead.',
                file: $context->file,
                line: $this->getLineFromPosition($context->code, $startPos),
                suggestion: 'Replace `use Filament\Notifications\Actions\Action` with `use Filament\Actions\Action`. See: ' . $this->filamentDocsUrl('notifications/overview'),
                isFixable: true,
                startPos: $startPos,
                endPos: $endPos,
                replacement: self::NEW_NAMESPACE,
            );
        }

        return $violations;
    }
}
