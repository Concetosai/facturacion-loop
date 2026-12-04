<?php

declare(strict_types=1);

use CfdiUtils\OpenSSL\OpenSSL;
use PhpCfdi\Finkok\FinkokEnvironment;
use PhpCfdi\Finkok\FinkokSettings;
use PhpCfdi\Finkok\QuickFinkok;

test('can be stamp a invoice', function () {
    $cerFile = __DIR__.'/EKU9003173C9.cer';
    $cerPemFile = __DIR__.'/EKU9003173C9.cer.pem';
    $keyFile = __DIR__.'/EKU9003173C9.key';
    $keyPemFile = $keyFile.'.pem';
    $keyPass = '12345678a';
    $keyPemPass = 'mipass';

    // OpenSSL::checkOutputFile() rechaza archivos existentes con contenido,
    // así que limpiamos artefactos de corridas previas para que el test sea re-ejecutable.
    foreach ([$cerPemFile, $keyPemFile] as $generated) {
        if (file_exists($generated)) {
            unlink($generated);
        }
    }

    $cerContents = file_get_contents($cerFile);
    $openssl = new OpenSSL();

    // .cer (DER) -> .cer.pem (PEM)
    $openssl->derCerConvert($cerFile, $cerPemFile);
    $pemCertificate = $openssl->derCerConvertPhp($cerContents);

    // .key (DER protegido con $keyPass) -> .key.pem (PEM protegido con $keyPemPass).
    // derKeyProtect() hace en un paso lo que antes hacíamos con
    // derKeyConvert() + pemKeyProtect() encadenados sobre un .u.pem intermedio.
    $openssl->derKeyProtect($keyFile, $keyPass, $keyPemFile, $keyPemPass);

    $keyPemContents = file_get_contents($keyPemFile);

    expect($keyPemContents)
        ->toContain('-----BEGIN ENCRYPTED PRIVATE KEY-----')
        ->toContain('-----END ENCRYPTED PRIVATE KEY-----')
        ->and(openssl_pkey_get_private($keyPemContents, $keyPemPass))
        ->not->toBeFalse('La .key.pem debe abrirse con el nuevo passphrase')
        ->and(openssl_pkey_get_private($keyPemContents, $keyPass))
        ->toBeFalse('La .key.pem ya no debe abrirse con el passphrase original');

    // $finkok = new QuickFinkok(new FinkokSettings('aarongomez@loopfabrik.com', 'F4cturac10n2025$!', FinkokEnvironment::makeDevelopment()));

});
