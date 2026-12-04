<?php

declare(strict_types=1);

use App\Actions\Cfdi\BuildCfdiXmlAction;
use App\Actions\Cfdi\ValidateCfdiXsdAction;
use App\Exceptions\Pac\CfdiValidationException;

require_once __DIR__.'/BuildCfdiXmlActionTest.php';

it('passes valid CFDI 4.0 XML', function (): void {
    $xml = resolve(BuildCfdiXmlAction::class)->execute(makeCfdiDataSample());

    resolve(ValidateCfdiXsdAction::class)->execute($xml);

    expect(true)->toBeTrue();
});

it('throws CfdiValidationException on invalid XML', function (): void {
    $invalid = '<?xml version="1.0" encoding="UTF-8"?><cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" Version="4.0"/>';

    resolve(ValidateCfdiXsdAction::class)->execute($invalid);
})->throws(CfdiValidationException::class, 'XSD');
