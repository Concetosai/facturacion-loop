<?php

use Filacheck\Enums\RuleCategory;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Rules\Rule;
use Filacheck\Support\Context;
use Filacheck\Support\Violation;
use FilacheckPro\Reporting\JsonReporter;
use PhpParser\Node;
use Symfony\Component\Console\Output\BufferedOutput;

function jsonReporterTestMake(): array
{
    $output = new BufferedOutput;

    return [new JsonReporter($output), $output];
}

function jsonReporterTestDecode(BufferedOutput $output): array
{
    $decoded = json_decode(trim($output->fetch()), true);
    expect($decoded)->toBeArray();

    return $decoded;
}

it('emits pass shape when there are no violations', function () {
    [$reporter, $output] = jsonReporterTestMake();

    $reporter->report([], []);

    expect(jsonReporterTestDecode($output))->toBe([
        'result' => 'pass',
        'issues' => 0,
    ]);
});

it('drops silent violations and emits pass when only silent ones remain', function () {
    [$reporter, $output] = jsonReporterTestMake();

    $silent = new Violation(
        level: 'warning',
        message: 'hidden',
        file: '/tmp/whatever.php',
        line: 1,
        silent: true,
    );

    $reporter->report([], [$silent]);

    expect(jsonReporterTestDecode($output))->toBe([
        'result' => 'pass',
        'issues' => 0,
    ]);
});

it('serializes a violation with combined message and null fix', function () {
    $violation = new Violation(
        level: 'warning',
        message: 'Notification-specific Action namespace is deprecated.',
        file: '/tmp/whatever.php',
        line: 2,
        suggestion: 'Use Filament\Actions\Action instead.',
        rule: 'deprecated-notification-action-namespace',
        isFixable: true,
        startPos: 10,
        endPos: 50,
        replacement: 'Filament\Actions\Action',
    );

    [$reporter, $output] = jsonReporterTestMake();
    $reporter->report([], [$violation]);

    $payload = jsonReporterTestDecode($output);

    expect($payload['result'])->toBe('fail');
    expect($payload['issues'])->toHaveCount(1);

    $issue = $payload['issues'][0];
    expect($issue['rule'])->toBe('deprecated-notification-action-namespace');
    expect($issue['line'])->toBe(2);
    expect($issue['message'])->toBe(
        'Notification-specific Action namespace is deprecated. Use Filament\Actions\Action instead.'
    );
    // Fix is always null in agent mode: CodeFixer applies auto-fixable
    // issues with byte precision via the forced --fix flag before this
    // reporter ever runs, so any item the agent sees is something it must
    // handle manually using `message`.
    expect($issue['fix'])->toBeNull();
});

it('emits fix=null for unfixable violations', function () {
    $violation = new Violation(
        level: 'warning',
        message: 'Cannot auto-fix this one.',
        file: '/tmp/foo.php',
        line: 10,
        rule: 'manual-only-rule',
        isFixable: false,
    );

    [$reporter, $output] = jsonReporterTestMake();
    $reporter->report([], [$violation]);

    $payload = jsonReporterTestDecode($output);

    expect($payload['result'])->toBe('fail');
    expect($payload['issues'][0]['fix'])->toBeNull();
});

it('reportWithFixes drops fixable violations whose files were fully fixed', function () {
    $fixable = new Violation(
        level: 'warning',
        message: 'Fixable issue.',
        file: '/tmp/clean.php',
        line: 1,
        rule: 'some-rule',
        isFixable: true,
        startPos: 0,
        endPos: 1,
        replacement: 'X',
    );

    $unfixable = new Violation(
        level: 'warning',
        message: 'Unfixable issue.',
        file: '/tmp/clean.php',
        line: 2,
        rule: 'manual-only-rule',
        isFixable: false,
    );

    [$reporter, $output] = jsonReporterTestMake();

    $reporter->reportWithFixes(
        [],
        [$fixable, $unfixable],
        ['byFile' => ['/tmp/clean.php' => ['fixed' => 1, 'skipped' => 0]]]
    );

    $payload = jsonReporterTestDecode($output);

    expect($payload['result'])->toBe('fail');
    expect($payload['issues'])->toHaveCount(1);
    expect($payload['issues'][0]['rule'])->toBe('manual-only-rule');
});

it('uses ProvidesAgentFix when the emitting rule implements it', function () {
    $rule = new class implements Rule, ProvidesAgentFix {
        public function name(): string
        {
            return 'fake-agent-fix-rule';
        }

        public function category(): RuleCategory
        {
            return RuleCategory::BestPractices;
        }

        public function check(Node $node, Context $context): array
        {
            return [];
        }

        public function agentFix(Violation $violation): mixed
        {
            return [
                'instructions' => 'Do the thing.',
                'steps' => ['step one', 'step two'],
            ];
        }
    };

    $violation = new Violation(
        level: 'warning',
        message: 'Something is off.',
        file: '/tmp/foo.php',
        line: 7,
        rule: 'fake-agent-fix-rule',
    );

    [$reporter, $output] = jsonReporterTestMake();
    $reporter->report([$rule], [$violation]);

    $payload = jsonReporterTestDecode($output);

    expect($payload['issues'][0]['fix'])->toBe([
        'instructions' => 'Do the thing.',
        'steps' => ['step one', 'step two'],
    ]);
});

it('falls back to fix=null when the rule does not implement ProvidesAgentFix', function () {
    $rule = new class implements Rule {
        public function name(): string
        {
            return 'plain-rule';
        }

        public function category(): RuleCategory
        {
            return RuleCategory::BestPractices;
        }

        public function check(Node $node, Context $context): array
        {
            return [];
        }
    };

    $violation = new Violation(
        level: 'warning',
        message: 'Manual issue.',
        file: '/tmp/foo.php',
        line: 1,
        rule: 'plain-rule',
    );

    [$reporter, $output] = jsonReporterTestMake();
    $reporter->report([$rule], [$violation]);

    $payload = jsonReporterTestDecode($output);

    expect($payload['issues'][0]['fix'])->toBeNull();
});

it('falls back to fix=null when the rule lookup misses entirely', function () {
    $violation = new Violation(
        level: 'warning',
        message: 'Orphan violation.',
        file: '/tmp/foo.php',
        line: 1,
        rule: 'no-such-rule',
    );

    [$reporter, $output] = jsonReporterTestMake();
    $reporter->report([], [$violation]);

    $payload = jsonReporterTestDecode($output);

    expect($payload['issues'][0]['fix'])->toBeNull();
});

it('reportWithFixes keeps everything in a file with skipped fixes', function () {
    $fixable = new Violation(
        level: 'warning',
        message: 'Fixable issue.',
        file: '/tmp/skipped.php',
        line: 1,
        rule: 'some-rule',
        isFixable: true,
        startPos: 0,
        endPos: 1,
        replacement: 'X',
    );

    [$reporter, $output] = jsonReporterTestMake();

    $reporter->reportWithFixes(
        [],
        [$fixable],
        ['byFile' => ['/tmp/skipped.php' => ['fixed' => 0, 'skipped' => 1]]]
    );

    $payload = jsonReporterTestDecode($output);

    expect($payload['result'])->toBe('fail');
    expect($payload['issues'])->toHaveCount(1);
});
