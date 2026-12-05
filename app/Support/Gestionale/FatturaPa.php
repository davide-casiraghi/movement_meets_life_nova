<?php

namespace App\Support\Gestionale;

use DOMDocument;
use DOMNode;
use DOMXPath;
use InvalidArgumentException;

/**
 * Reads an Italian electronic invoice (FatturaPA / FatturaElettronica XML, as received from the SdI),
 * also signed (.p7m, CAdES): the data for "Contabilità > Fatture Passive" and for its readable PDF.
 * Only the first body is read (an XML with several invoices, "lotto", is rare for a practice).
 */
class FatturaPa
{
    private DOMXPath $xpath;

    private function __construct(private DOMDocument $document)
    {
        $this->xpath = new DOMXPath($document);
    }

    /** @throws InvalidArgumentException when it is not a FatturaPA */
    public static function fromFile(string $contents, string $fileName = ''): self
    {
        $xml = str_ends_with(strtolower($fileName), '.p7m') || ! str_contains(substr($contents, 0, 200), '<')
            ? self::unwrapP7m($contents)
            : $contents;

        // No external entities or network access while parsing a file received from outside.
        $document = new DOMDocument;
        $loaded = @$document->loadXML(self::stripBom($xml), LIBXML_NONET | LIBXML_NOBLANKS);
        if (! $loaded || $document->documentElement?->localName !== 'FatturaElettronica') {
            throw new InvalidArgumentException('Il file non è una fattura elettronica (FatturaPA).');
        }

        return new self($document);
    }

    /** The XML signed in a .p7m (DER, or the same in base64). */
    public static function unwrapP7m(string $contents): string
    {
        foreach ([$contents, base64_decode(preg_replace('/\s+/', '', $contents) ?? '', true) ?: null] as $der) {
            if ($der === null || $der === '') {
                continue;
            }
            $in = tempnam(sys_get_temp_dir(), 'p7m');
            $out = tempnam(sys_get_temp_dir(), 'xml');
            try {
                file_put_contents($in, $der);
                // Only the content: the signature is not checked here (the SdI already did).
                if (@openssl_cms_verify($in, OPENSSL_CMS_NOVERIFY | OPENSSL_CMS_BINARY | OPENSSL_CMS_NOSIGS, null, [], null, $out, null, null, OPENSSL_ENCODING_DER)) {
                    $xml = (string) file_get_contents($out);
                    if (str_contains($xml, 'FatturaElettronica')) {
                        return $xml;
                    }
                }
            } finally {
                @unlink($in);
                @unlink($out);
            }
        }

        throw new InvalidArgumentException('Impossibile leggere il file .p7m: non contiene una fattura elettronica.');
    }

    /** Name of the supplier: Denominazione, or Nome Cognome. */
    public function supplier(): string
    {
        return $this->party('CedentePrestatore');
    }

    public function customer(): string
    {
        return $this->party('CessionarioCommittente');
    }

    /** Partita IVA of the supplier ("IT01234567890"), or its codice fiscale. */
    public function supplierVat(): ?string
    {
        $country = $this->value('//*[local-name()="CedentePrestatore"]//*[local-name()="IdFiscaleIVA"]/*[local-name()="IdPaese"]');
        $code = $this->value('//*[local-name()="CedentePrestatore"]//*[local-name()="IdFiscaleIVA"]/*[local-name()="IdCodice"]');

        return $code ? ($country ?? '').$code : $this->value('//*[local-name()="CedentePrestatore"]//*[local-name()="CodiceFiscale"]');
    }

    public function number(): ?string
    {
        return $this->value($this->general('Numero'));
    }

    /** "Y-m-d". */
    public function date(): ?string
    {
        return $this->value($this->general('Data'));
    }

    public function documentType(): ?string
    {
        return $this->value($this->general('TipoDocumento'));
    }

    /** ImportoTotaleDocumento, otherwise the sum of the taxable amounts and the VAT of the summary. */
    public function total(): ?string
    {
        $total = $this->value($this->general('ImportoTotaleDocumento'));
        if ($total !== null) {
            return number_format((float) $total, 2, '.', '');
        }

        $sum = 0.0;
        foreach ($this->summary() as $row) {
            $sum += (float) $row['taxable'] + (float) $row['vat'];
        }

        return $this->summary() ? number_format($sum, 2, '.', '') : null;
    }

    /** @return list<array{description: string, quantity: ?string, unit_price: ?string, total: ?string, vat_rate: ?string}> */
    public function lines(): array
    {
        return array_map(fn (DOMNode $line) => [
            'description' => (string) $this->value('./*[local-name()="Descrizione"]', $line),
            'quantity' => $this->value('./*[local-name()="Quantita"]', $line),
            'unit_price' => $this->value('./*[local-name()="PrezzoUnitario"]', $line),
            'total' => $this->value('./*[local-name()="PrezzoTotale"]', $line),
            'vat_rate' => $this->value('./*[local-name()="AliquotaIVA"]', $line),
        ], iterator_to_array($this->xpath->query($this->body().'//*[local-name()="DettaglioLinee"]')));
    }

    /** @return list<array{vat_rate: ?string, nature: ?string, taxable: ?string, vat: ?string}> */
    public function summary(): array
    {
        return array_map(fn (DOMNode $row) => [
            'vat_rate' => $this->value('./*[local-name()="AliquotaIVA"]', $row),
            'nature' => $this->value('./*[local-name()="Natura"]', $row),
            'taxable' => $this->value('./*[local-name()="ImponibileImporto"]', $row),
            'vat' => $this->value('./*[local-name()="Imposta"]', $row),
        ], iterator_to_array($this->xpath->query($this->body().'//*[local-name()="DatiRiepilogo"]')));
    }

    /** @return array{due_on: ?string, iban: ?string, amount: ?string} */
    public function payment(): array
    {
        $detail = $this->body().'//*[local-name()="DettaglioPagamento"]';

        return [
            'due_on' => $this->value($detail.'/*[local-name()="DataScadenzaPagamento"]'),
            'iban' => $this->value($detail.'/*[local-name()="IBAN"]'),
            'amount' => $this->value($detail.'/*[local-name()="ImportoPagamento"]'),
        ];
    }

    public function causale(): ?string
    {
        $parts = array_map(fn (DOMNode $node) => trim($node->textContent), iterator_to_array($this->xpath->query($this->general('Causale'))));

        return $parts ? implode(' ', $parts) : null;
    }

    private function party(string $role): string
    {
        $base = '//*[local-name()="'.$role.'"]/*[local-name()="DatiAnagrafici"]/*[local-name()="Anagrafica"]';
        $name = $this->value($base.'/*[local-name()="Denominazione"]')
            ?? trim(($this->value($base.'/*[local-name()="Nome"]') ?? '').' '.($this->value($base.'/*[local-name()="Cognome"]') ?? ''));

        return $name !== '' ? $name : 'Fornitore sconosciuto';
    }

    private function body(): string
    {
        return '(//*[local-name()="FatturaElettronicaBody"])[1]';
    }

    private function general(string $field): string
    {
        return $this->body().'/*[local-name()="DatiGenerali"]/*[local-name()="DatiGeneraliDocumento"]/*[local-name()="'.$field.'"]';
    }

    private function value(string $query, ?DOMNode $context = null): ?string
    {
        $node = $this->xpath->query($query, $context)->item(0);
        $value = $node ? trim($node->textContent) : '';

        return $value !== '' ? $value : null;
    }

    private static function stripBom(string $xml): string
    {
        return str_starts_with($xml, "\xEF\xBB\xBF") ? substr($xml, 3) : $xml;
    }
}
