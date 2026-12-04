<?php

use FilacheckPro\Rules\FileUploadMissingAcceptedFileTypesRule;

it('detects FileUpload without accepted file types', function () {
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

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('missing file type validation', $violations);
});

it('passes when FileUpload has acceptedFileTypes', function () {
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
                ->acceptedFileTypes(['application/pdf', 'image/jpeg'])
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertNoViolations($violations);
});

it('passes when FileUpload has image', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('avatar')
                ->label('Avatar')
                ->image()
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertNoViolations($violations);
});

it('detects SpatieMediaLibraryFileUpload without accepted file types', function () {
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

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('SpatieMediaLibraryFileUpload', $violations);
});

it('passes when SpatieMediaLibraryFileUpload has acceptedFileTypes', function () {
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
                ->acceptedFileTypes(['image/png', 'image/jpeg']),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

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

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertNoViolations($violations);
});

it('detects only the FileUpload missing accepted file types when multiple exist', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('avatar')
                ->acceptedFileTypes(['image/png'])
                ->maxSize(1024),
            FileUpload::make('document')
                ->label('Document'),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertViolationCount(1, $violations);
});

it('passes when acceptedFileTypes is before other methods in chain', function () {
    $code = <<<'PHP'
<?php

use Filament\Forms\Components\FileUpload;

class TestResource
{
    public function form(): array
    {
        return [
            FileUpload::make('attachment')
                ->acceptedFileTypes(['application/pdf'])
                ->label('Attachment')
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertNoViolations($violations);
});

it('detects FileUpload when acceptedFileTypes is commented out', function () {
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
                // ->acceptedFileTypes(['application/pdf', 'image/jpeg'])
                ->required(),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertViolationCount(1, $violations);
    $this->assertViolationContains('missing file type validation', $violations);
});

it('passes when acceptedFileTypes follows a closure in the chain', function () {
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
                ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                    return 'test.' . $file->getClientOriginalExtension();
                })
                ->acceptedFileTypes(['image/jpeg', 'image/png']),
        ];
    }
}
PHP;

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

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

    $violations = $this->scanCode(new FileUploadMissingAcceptedFileTypesRule, $code);

    $this->assertViolationCount(1, $violations);
});
