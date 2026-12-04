<?php

use FilacheckPro\Rules\HeavyClosureInFormatStateRule;

it('detects Model::find() inside formatStateUsing closure', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use App\Models\User;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('user_id')
                ->formatStateUsing(function ($state) {
                    return User::find($state)->name;
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new HeavyClosureInFormatStateRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('formatStateUsing()', $violations);
});

it('detects DB::table() inside formatStateUsing closure', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\Facades\DB;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('category_id')
                ->formatStateUsing(function ($state) {
                    return DB::table('categories')->where('id', $state)->value('name');
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new HeavyClosureInFormatStateRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('detects Model::where()->first() inside formatStateUsing arrow function', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use App\Models\Category;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('category_id')
                ->formatStateUsing(fn ($state) => Category::where('id', $state)->first()->name),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new HeavyClosureInFormatStateRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('passes when closure has no database operations', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('price')
                ->formatStateUsing(function ($state) {
                    return '$' . number_format($state / 100, 2);
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new HeavyClosureInFormatStateRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when formatStateUsing is not present', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('name')
                ->sortable()
                ->searchable(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new HeavyClosureInFormatStateRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when closure uses collection methods not database queries', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('tags')
                ->formatStateUsing(function ($state) {
                    return collect(explode(',', $state))->first();
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new HeavyClosureInFormatStateRule, $code);

    $this->assertNoViolations($violations);
});

it('detects Model::query() inside formatStateUsing closure', function () {
    $code = <<<'PHP'
<?php

use Filament\Tables\Columns\TextColumn;
use App\Models\Tag;

class TestResource
{
    public function table(): array
    {
        return [
            TextColumn::make('id')
                ->formatStateUsing(function ($state) {
                    return Tag::query()->where('post_id', $state)->pluck('name')->join(', ');
                }),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new HeavyClosureInFormatStateRule, $code);

    $this->assertViolationCount(1, $violations);
});
