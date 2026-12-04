<?php

use FilacheckPro\Rules\DeprecatedNotificationActionNamespaceRule;

it('detects deprecated notification action namespace', function () {
    $code = <<<'PHP'
<?php

use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;

class TestResource
{
    public function sendNotification(): void
    {
        Notification::make()
            ->title('Saved')
            ->actions([
                Action::make('view')->button(),
            ])
            ->send();
    }
}
PHP;

    $violations = $this->scanCode(new DeprecatedNotificationActionNamespaceRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('Filament\Actions\Action', $violations);
});

it('passes when consolidated namespace is used', function () {
    $code = <<<'PHP'
<?php

use Filament\Actions\Action;
use Filament\Notifications\Notification;

class TestResource
{
    public function sendNotification(): void
    {
        Notification::make()
            ->title('Saved')
            ->actions([
                Action::make('view')->button(),
            ])
            ->send();
    }
}
PHP;

    $violations = $this->scanCode(new DeprecatedNotificationActionNamespaceRule, $code);

    $this->assertNoViolations($violations);
});

it('ignores other notification namespace imports', function () {
    $code = <<<'PHP'
<?php

use Filament\Notifications\Notification;

class TestResource
{
    public function sendNotification(): void
    {
        Notification::make()->title('Saved')->send();
    }
}
PHP;

    $violations = $this->scanCode(new DeprecatedNotificationActionNamespaceRule, $code);

    $this->assertNoViolations($violations);
});

it('marks violations as fixable', function () {
    $code = <<<'PHP'
<?php

use Filament\Notifications\Actions\Action;

class TestResource {}
PHP;

    $violations = $this->scanCode(new DeprecatedNotificationActionNamespaceRule, $code);

    $this->assertViolationIsFixable($violations);
});

it('fixes namespace to consolidated version', function () {
    $code = <<<'PHP'
<?php

use Filament\Notifications\Actions\Action;

class TestResource {}
PHP;

    $fixedCode = $this->scanAndFix(new DeprecatedNotificationActionNamespaceRule, $code);

    expect($fixedCode)->toContain('use Filament\Actions\Action;');
    expect($fixedCode)->not->toContain('Filament\Notifications\Actions\Action');
});

it('ignores unrelated action namespaces', function () {
    $code = <<<'PHP'
<?php

use App\Notifications\Actions\Action;

class TestResource {}
PHP;

    $violations = $this->scanCode(new DeprecatedNotificationActionNamespaceRule, $code);

    $this->assertNoViolations($violations);
});
