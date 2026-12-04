<?php

use FilacheckPro\Rules\TooManyColumnsRule;

it('detects tables with more than 10 columns', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
            TextColumn::make('col6'),
            TextColumn::make('col7'),
            TextColumn::make('col8'),
            TextColumn::make('col9'),
            TextColumn::make('col10'),
            TextColumn::make('col11'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('11 columns', $violations);
});

it('passes when columns count is 10 or less', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertNoViolations($violations);
});

it('excludes columns with toggleable(isToggledHiddenByDefault: true) from count', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
            TextColumn::make('col6'),
            TextColumn::make('col7'),
            TextColumn::make('col8'),
            TextColumn::make('col9'),
            TextColumn::make('col10')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('col11')->toggleable(isToggledHiddenByDefault: true),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertNoViolations($violations);
});

it('still counts columns with toggleable() without isToggledHiddenByDefault', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
            TextColumn::make('col6'),
            TextColumn::make('col7'),
            TextColumn::make('col8'),
            TextColumn::make('col9'),
            TextColumn::make('col10')->toggleable(),
            TextColumn::make('col11')->toggleable(),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('11 columns', $violations);
});

it('counts visible columns correctly when some are hidden by default', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
            TextColumn::make('col6'),
            TextColumn::make('col7'),
            TextColumn::make('col8'),
            TextColumn::make('col9'),
            TextColumn::make('col10'),
            TextColumn::make('col11'),
            TextColumn::make('col12')->toggleable(isToggledHiddenByDefault: true),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('11 columns', $violations);
});

it('excludes columns with toggleable hidden by default via positional arg', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
            TextColumn::make('col6'),
            TextColumn::make('col7'),
            TextColumn::make('col8'),
            TextColumn::make('col9'),
            TextColumn::make('col10')->toggleable(true, true),
            TextColumn::make('col11')->toggleable(true, true),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertNoViolations($violations);
});

it('still counts columns with isToggledHiddenByDefault: false', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
            TextColumn::make('col6'),
            TextColumn::make('col7'),
            TextColumn::make('col8'),
            TextColumn::make('col9'),
            TextColumn::make('col10')->toggleable(isToggledHiddenByDefault: false),
            TextColumn::make('col11')->toggleable(isToggledHiddenByDefault: false),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('11 columns', $violations);
});

it('passes for exactly 10 columns', function () {
    $code = <<<'PHP'
<?php

class TestResource
{
    public function table($table)
    {
        return $table->columns([
            TextColumn::make('col1'),
            TextColumn::make('col2'),
            TextColumn::make('col3'),
            TextColumn::make('col4'),
            TextColumn::make('col5'),
            TextColumn::make('col6'),
            TextColumn::make('col7'),
            TextColumn::make('col8'),
            TextColumn::make('col9'),
            TextColumn::make('col10'),
        ]);
    }
}
PHP;

    $violations = $this->scanCode(new TooManyColumnsRule, $code);

    $this->assertNoViolations($violations);
});
