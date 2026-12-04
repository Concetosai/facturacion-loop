<?php

namespace FilacheckPro\Rules;

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\Concerns\ExtractsStatementSegment;
use Filacheck\Rules\Concerns\ResolvesClassBasename;
use Filacheck\Rules\Concerns\ResolvesFilamentDocsUrl;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Rules\Rule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use PhpParser\Node;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;

class FileUploadMissingMaxSizeRule implements ProvidesAgentFix, Rule
{
    use ExtractsStatementSegment;
    use ResolvesClassBasename;
    use ResolvesFilamentDocsUrl;

    private const APPLICABLE_COMPONENTS = [
        'FileUpload',
        'SpatieMediaLibraryFileUpload',
    ];

    /** @var array<string, string> */
    private array $violationContext = [];

    public function name(): string
    {
        return 'file-upload-missing-max-size';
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

        if ($this->statementHasMaxSize($context->code, $node->getStartLine())) {
            return [];
        }

        $this->violationContext[$context->file.':'.$node->getStartLine()] = $shortName;

        return [
            new Violation(
                level: 'warning',
                message: "{$shortName} is missing `maxSize()` to limit upload file size.",
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: 'Add `->maxSize(1024)` (or your desired limit in KB) to prevent excessively large file uploads. See: ' . $this->filamentDocsUrl('forms/file-upload#file-size-validation'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        $component = $this->violationContext[$violation->file.':'.$violation->line] ?? 'FileUpload';

        return [
            'instructions' => "Cap the upload size on this {$component} to protect disk and memory.",
            'component' => $component,
            'next_steps' => [
                'Chain `->maxSize(1024)` (value is in kilobytes). Pick a number that matches the feature — e.g. 2048 for PDFs, 512 for avatars.',
                'Keep the limit at or below `upload_max_filesize` and `post_max_size` in php.ini, otherwise large uploads will fail at the PHP layer before Filament can emit a friendly error.',
                'If different panels or forms need different limits, read the value from config rather than hard-coding.',
            ],
            'docs' => $this->filamentDocsUrl('forms/file-upload#file-size-validation'),
        ];
    }

    private function statementHasMaxSize(string $code, int $startLine): bool
    {
        $segment = $this->extractStatementSegment($code, $startLine);

        return (bool) preg_match('/->maxSize\s*\(/', $segment);
    }

}
