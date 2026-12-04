<?php

declare(strict_types=1);

namespace App\Services\Pac\Finkok;

use PhpCfdi\Finkok\FinkokEnvironment;
use PhpCfdi\Finkok\FinkokSettings;

final class FinkokSettingsFactory
{
    public static function make(): FinkokSettings
    {
        $environment = config('services.finkok.environment') === 'production'
            ? FinkokEnvironment::makeProduction()
            : FinkokEnvironment::makeDevelopment();

        return new FinkokSettings(
            (string) config('services.finkok.username'),
            (string) config('services.finkok.password'),
            $environment,
        );
    }
}
