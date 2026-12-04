<?php

use FilacheckPro\Rules\FileUploadMissingMaxSizeRule;

it('detects FileUpload without maxSize', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('attachment')
                ->label('Attachment')
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('maxSize()', $violations);
});

it('passes when FileUpload has maxSize', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('attachment')
                ->label('Attachment')
                ->maxSize(1024)
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertNoViolations($violations);
});

it('detects SpatieMediaLibraryFileUpload without maxSize', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            SpatieMediaLibraryFileUpload::make('avatar')
                ->collection('avatars'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('SpatieMediaLibraryFileUpload', $violations);
});

it('passes when SpatieMediaLibraryFileUpload has maxSize', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            SpatieMediaLibraryFileUpload::make('avatar')
                ->collection('avatars')
                ->maxSize(2048),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertNoViolations($violations);
});

it('ignores unrelated components', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\Select;

class TestResource
{
    public function form(): array
    {
        return [
            Select::make('status')
                ->options(['draft' => 'Draft', 'published' => 'Published']),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertNoViolations($violations);
});

it('detects only the FileUpload missing maxSize when multiple exist', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('avatar')
                ->maxSize(1024)
                ->image(),
            FileUpload::make('document')
                ->label('Document'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('passes when maxSize is before other methods in chain', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('attachment')
                ->maxSize(512)
                ->label('Attachment')
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertNoViolations($violations);
});

it('detects FileUpload when maxSize is commented out', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('attachment')
                ->label('Attachment')
                // ->maxSize(1024)
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('maxSize()', $violations);
});

it('passes when maxSize follows a closure in the chain', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('avatar')
                ->image()
                ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                    return 'test.' . $file->getClientOriginalExtension();
                })
                ->maxSize(512),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertNoViolations($violations);
});

it('detects bare FileUpload with no chained methods', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('file'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingMaxSizeRule, $code);

    $this->assertViolationCount(1, $violations);
});
