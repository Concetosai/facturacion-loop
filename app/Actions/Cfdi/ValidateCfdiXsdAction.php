<?php

declare(strict_types=1);

namespace App\Actions\Cfdi;

use App\Exceptions\Pac\CfdiValidationException;
use DOMDocument;
use LibXMLError;

/**
 * Validates a CFDI 4.0 XML string against the SAT XSD bundled in docs/resources/cfdiv40.xsd.
 *
 * XXE mitigation (Threat T-04-30):
 * - LIBXML_NONET disables network access during entity resolution.
 * - libxml_set_external_entity_loader(null) blocks external entity loading entirely.
 */
final readonly class ValidateCfdiXsdAction
{
    public function execute(string $xml): void
    {
        $previousUseErrors = libxml_use_internal_errors(true);
        libxml_set_external_entity_loader(
            static fn (?string $publicId, ?string $systemId, array $context): ?string => null,
        );

        try {
            $dom = new DOMDocument();
            $dom->loadXML($xml, LIBXML_NONET);

            if (! $dom->schemaValidate(base_path('docs/resources/cfdiv40.xsd'))) {
                $errors = array_map(
                    static fn (LibXMLError $error): string => mb_trim($error->message).' (line '.$error->line.')',
                    libxml_get_errors(),
                );
                libxml_clear_errors();

                throw new CfdiValidationException(
                    'XML inválido contra XSD CFDI 4.0: '.implode('; ', $errors),
                );
            }
        } finally {
            libxml_use_internal_errors($previousUseErrors);
            libxml_set_external_entity_loader(null);
        }
    }
}
