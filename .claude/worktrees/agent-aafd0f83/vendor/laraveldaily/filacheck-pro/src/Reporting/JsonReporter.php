<?php

namespace FilacheckPro\Reporting;

use Filacheck\Reporting\ReporterInterface;
use Filacheck\Rules\ProvidesAgentFix;
use Filacheck\Rules\Rule;
use Filacheck\Support\Violation;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Emits filacheck results as JSON for AI coding agents.
 *
 * Activated by FilacheckProServiceProvider when shipfastlabs/agent-detector
 * reports an active agent. The standalone CLI also forces --fix in this
 * mode (see RunContext / bin/filacheck), so by the time this reporter
 * runs CodeFixer has already byte-precisely applied every auto-fixable
 * issue. The remaining JSON output therefore lists items the agent must
 * handle manually.
 *
 * For richer per-rule guidance, rules can implement
 * {@see \Filacheck\Rules\ProvidesAgentFix}; this reporter will call
 * agentFix() on those rules to populate the `fix` field with structured
 * instructions instead of `null`.
 */
final class JsonReporter implements ReporterInterface
{
    public function __construct(private OutputInterface $output) {}

    /**
     * @param  Rule[]  $rules
     * @param  Violation[]  $violations
     */
    public function report(array $rules, array $violations): void
    {
        $this->emit($this->visibleViolations($violations), $rules);
    }

    /**
     * @param  Rule[]  $rules
     * @param  Violation[]  $violations
     * @param  array<string, mixed>  $fixResults
     */
    public function reportWithFixes(array $rules, array $violations, array $fixResults): void
    {
        $this->emit($this->filterRemaining($violations, $fixResults), $rules);
    }

    /**
     * @param  Violation[]  $violations
     * @param  Rule[]  $rules
     */
    private function emit(array $violations, array $rules): void
    {
        if ($violations === []) {
            $this->output->writeln((string) json_encode(
                ['result' => 'pass', 'issues' => 0],
                JSON_UNESCAPED_SLASHES
            ));

            return;
        }

        $ruleByName = $this->indexRulesByName($rules);

        $this->output->writeln((string) json_encode(
            [
                'result' => 'fail',
                'issues' => array_map(
                    fn (Violation $v) => $this->serialize($v, $ruleByName),
                    $violations
                ),
            ],
            JSON_UNESCAPED_SLASHES
        ));
    }

    /**
     * @param  array<string, Rule>  $ruleByName
     * @return array<string, mixed>
     */
    private function serialize(Violation $v, array $ruleByName): array
    {
        return [
            'rule'    => $v->rule,
            'file'    => $this->relativePath($v->file),
            'line'    => $v->line,
            'message' => $this->buildMessage($v),
            'fix'     => $this->resolveFix($v, $ruleByName),
        ];
    }

    private function buildMessage(Violation $v): string
    {
        if ($v->suggestion === null || $v->suggestion === '') {
            return $v->message;
        }

        return rtrim($v->message, '. ') . '. ' . $v->suggestion;
    }

    /**
     * Look up the rule that emitted this violation. If it implements
     * ProvidesAgentFix, ask it for structured fix instructions. Otherwise
     * the agent gets `fix: null` and falls back to `message`.
     *
     * @param  array<string, Rule>  $ruleByName
     * @return mixed
     */
    private function resolveFix(Violation $v, array $ruleByName): mixed
    {
        if ($v->rule === null) {
            return null;
        }

        $rule = $ruleByName[$v->rule] ?? null;

        if (! $rule instanceof ProvidesAgentFix) {
            return null;
        }

        return $rule->agentFix($v);
    }

    /**
     * @param  Rule[]  $rules
     * @return array<string, Rule>
     */
    private function indexRulesByName(array $rules): array
    {
        $byName = [];

        foreach ($rules as $rule) {
            if ($rule instanceof Rule) {
                $byName[$rule->name()] = $rule;
            }
        }

        return $byName;
    }

    /**
     * @param  Violation[]  $violations
     * @return Violation[]
     */
    private function visibleViolations(array $violations): array
    {
        return array_values(array_filter(
            $violations,
            fn (Violation $v) => ! $v->silent
        ));
    }

    /**
     * After CodeFixer runs, fixable violations whose files were fully
     * fixed are satisfied. We keep: anything not fixable, plus everything
     * in files that had at least one skipped fix.
     *
     * @param  Violation[]  $violations
     * @param  array<string, mixed>  $fixResults
     * @return Violation[]
     */
    private function filterRemaining(array $violations, array $fixResults): array
    {
        $skippedFiles = [];

        foreach (($fixResults['byFile'] ?? []) as $file => $stats) {
            if (($stats['skipped'] ?? 0) > 0) {
                $skippedFiles[$file] = true;
            }
        }

        return array_values(array_filter(
            $this->visibleViolations($violations),
            fn (Violation $v) => ! $v->isFixable || isset($skippedFiles[$v->file])
        ));
    }

    private function relativePath(string $absolute): string
    {
        $cwd = getcwd();

        if ($cwd !== false && str_starts_with($absolute, $cwd . DIRECTORY_SEPARATOR)) {
            return substr($absolute, strlen($cwd) + 1);
        }

        return $absolute;
    }
}
