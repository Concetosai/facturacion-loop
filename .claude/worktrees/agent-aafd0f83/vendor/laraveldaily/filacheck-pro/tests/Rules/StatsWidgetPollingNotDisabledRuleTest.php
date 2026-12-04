<?php

use FilacheckPro\Rules\StatsWidgetPollingNotDisabledRule;

it('detects StatsOverviewWidget without pollingInterval', function () {
    $code = <<<'PHP'
<?php

use Filament\Widgets\StatsOverviewWidget;

class OrderStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [];
    }
}
PHP;

    $violations = $this->scanCode(new StatsWidgetPollingNotDisabledRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('StatsOverviewWidget polls every 5 seconds', $violations);
    $this->assertViolationIsFixable($violations);
});

it('fixes StatsOverviewWidget by adding pollingInterval property', function () {
    $code = <<<'PHP'
<?php

use Filament\Widgets\StatsOverviewWidget;

class OrderStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [];
    }
}
PHP;

    $fixed = $this->scanAndFix(new StatsWidgetPollingNotDisabledRule, $code);

    expect($fixed)->toContain('protected ?string $pollingInterval = null;');
});

it('detects StatsOverviewWidget with non-null pollingInterval', function () {
    $code = <<<'PHP'
<?php

use Filament\Widgets\StatsOverviewWidget;

class OrderStatsWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '5s';

    protected function getStats(): array
    {
        return [];
    }
}
PHP;

    $violations = $this->scanCode(new StatsWidgetPollingNotDisabledRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('passes when pollingInterval is null', function () {
    $code = <<<'PHP'
<?php

use Filament\Widgets\StatsOverviewWidget;

class OrderStatsWidget extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        return [];
    }
}
PHP;

    $violations = $this->scanCode(new StatsWidgetPollingNotDisabledRule, $code);

    $this->assertNoViolations($violations);
});

it('passes for non-StatsOverviewWidget classes', function () {
    $code = <<<'PHP'
<?php

use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected function getData(): array
    {
        return [];
    }
}
PHP;

    $violations = $this->scanCode(new StatsWidgetPollingNotDisabledRule, $code);

    $this->assertNoViolations($violations);
});

it('passes for regular classes', function () {
    $code = <<<'PHP'
<?php

class SomeService
{
    public function handle(): void
    {
    }
}
PHP;

    $violations = $this->scanCode(new StatsWidgetPollingNotDisabledRule, $code);

    $this->assertNoViolations($violations);
});
