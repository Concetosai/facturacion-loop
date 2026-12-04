<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Models\Csd;
use CfdiUtils\CfdiCreator40;
use CfdiUtils\Nodes\XmlNodeUtils;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use PhpCfdi\Credentials\Credential;
use RuntimeException;

/**
 * Seals a CFDI 4.0 XML string with the active CSD.
 *
 * Pipeline:
 * 1. Re-load the pre-sello XML into cfdiutils so canonicalization is driven by the
 *    same library that will build the CadenaOriginal (Pitfall 2: divergent canonicalization
 *    breaks the signature).
 * 2. Inject NoCertificado (decimal, not binary — Phase 2 lesson) and Certificado (PEM one-line).
 * 3. Compute CadenaOriginal via cfdiutils XSLT and sign SHA-256 with phpcfdi/credentials.
 * 4. Inject base64(Sello) and return the sealed XML.
 */
final readonly class SealCfdiAction
{
    public function execute(string $xmlPreSello, Csd $csd): string
    {
        $credential = $this->loadCredential($csd);

        $creator = CfdiCreator40::newUsingNode(XmlNodeUtils::nodeFromXmlString($xmlPreSello));
        $comprobante = $creator->comprobante();

        $comprobante->addAttributes([
            'NoCertificado' => $credential->certificate()->serialNumber()->decimal(),
            'Certificado' => $credential->certificate()->pemAsOneLine(),
        ]);

        $cadenaOriginal = $creator->buildCadenaDeOrigen();
        $sello = base64_encode($credential->sign($cadenaOriginal, OPENSSL_ALGO_SHA256));

        $comprobante->addAttributes(['Sello' => $sello]);

        return $creator->asXml();
    }

    /**
     * Decrypts the CSD .key + .cer bytes from private storage and instantiates a Credential.
     *
     * Credential::openFiles is used (not Credential::create) because the installed
     * phpcfdi/credentials version exposes file-based constructors. Tmp files are written
     * and cleaned up to avoid leaving decrypted key material on disk.
     */
    private function loadCredential(Csd $csd): Credential
    {
        $encryptedKey = Storage::disk('local')->get($csd->key_path);

        if ($encryptedKey === null) {
            throw new RuntimeException('No se pudo leer el archivo .key del CSD activo.');
        }

        $keyContents = Crypt::decryptString($encryptedKey);
        $cerContents = Storage::disk('local')->get($csd->cer_path);

        if ($cerContents === null) {
            throw new RuntimeException('No se pudo leer el archivo .cer del CSD activo.');
        }

        $tmpDir = storage_path('app/private/tmp');
        if (! is_dir($tmpDir) && ! @mkdir($tmpDir, 0700, true) && ! is_dir($tmpDir)) {
            throw new RuntimeException('No se pudo crear el directorio temporal para el CSD.');
        }

        @chmod($tmpDir, 0700);

        $suffix = bin2hex(random_bytes(8));
        $tmpCer = $tmpDir.'/cfdi-cer-'.$suffix;
        $tmpKey = $tmpDir.'/cfdi-key-'.$suffix;

        try {
            if (file_put_contents($tmpCer, $cerContents) === false) {
                throw new RuntimeException('No se pudo escribir el archivo temporal .cer.');
            }

            if (file_put_contents($tmpKey, $keyContents) === false) {
                throw new RuntimeException('No se pudo escribir el archivo temporal .key.');
            }

            @chmod($tmpCer, 0600);
            @chmod($tmpKey, 0600);

            return Credential::openFiles($tmpCer, $tmpKey, $csd->passphrase_encrypted);
        } finally {
            if (is_file($tmpCer)) {
                @unlink($tmpCer);
            }

            if (is_file($tmpKey)) {
                @unlink($tmpKey);
            }
        }
    }
}
