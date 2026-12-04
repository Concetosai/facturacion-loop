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

class FileUploadMissingAcceptedFileTypesRule implements ProvidesAgentFix, Rule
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
        return 'file-upload-missing-accepted-file-types';
    }

    public function category(): RuleCategory
    {
        return RuleCategory::Security;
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

        if ($this->statementHasAcceptedFileTypes($context->code, $node->getStartLine())) {
            return [];
        }

        $this->violationContext[$context->file.':'.$node->getStartLine()] = $shortName;

        return [
            new Violation(
                level: 'warning',
                message: "{$shortName} is missing file type validation.",
                file: $context->file,
                line: $node->getStartLine(),
                suggestion: "Add '->acceptedFileTypes([...])' or '->image()' to restrict allowed file types. See: " . $this->filamentDocsUrl('forms/file-upload#file-type-validation'),
            ),
        ];
    }

    public function agentFix(Violation $violation): mixed
    {
        $component = $this->violationContext[$violation->file.':'.$violation->line] ?? 'FileUpload';

        return [
            'instructions' => "Restrict the accepted MIME types on this {$component} so users cannot upload arbitrary file types.",
            'component' => $component,
            'next_steps' => [
                "Chain `->acceptedFileTypes([...])` with the tightest whitelist that fits the feature (e.g. `['application/pdf']` for a contract uploader, `['image/jpeg', 'image/png', 'image/webp']` for avatars).",
                'For image-only fields prefer the shorthand `->image()` which also enables image previews and cropping.',
                'Mirror the restriction with backend validation (`FormRequest` rules or a custom rule) — client-side MIME checks can be bypassed.',
                'If the field accepts many types, document the list in a config constant rather than inlining a long array.',
            ],
            'docs' => $this->filamentDocsUrl('forms/file-upload#file-type-validation'),
        ];
    }

    private function statementHasAcceptedFileTypes(string $code, int $startLine): bool
    {
        $segment = $this->extractStatementSegment($code, $startLine);

        return (bool) preg_match('/->acceptedFileTypes\s*\(/', $segment)
            || (bool) preg_match('/->image\s*\(/', $segment);
    }

}
