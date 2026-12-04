<?php

declare(strict_types=1);

use App\Services\Pac\Contracts\PacServiceInterface;
use PhpCfdi\Finkok\FinkokSettings;

it('FinkokSettings singleton resolves from container', function (): void {
    config([
        'services.finkok.username' => 'test',
        'services.finkok.password' => 'test',
        'services.finkok.environment' => 'development',
    ]);

    expect(resolve(FinkokSettings::class))->toBeInstanceOf(FinkokSettings::class);
});

it('PacServiceInterface exists as contract', function (): void {
    expect(interface_exists(PacServiceInterface::class))->toBeTrue();
});
