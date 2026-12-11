<?php

namespace App\Services\Gestionale;

use App\Models\AccessLog;
use App\Models\ConsentType;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Models\SignatureRequest;
use App\Models\SignedDocument;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Simple electronic signature (FES, art. 3 eIDAS and art. 20 CAD) of forms of the Modulistica,
 * signed in the practice on a screen (tablet, phone or computer) by the patient or a legal
 * representative.
 *
 * The signed PDF has the handwritten signature drawn on the screen and a last page with what
 * makes it evidence: who signed, the consents given or refused, date and time, IP address and
 * device, who collected the signature, the SHA-256 of the text signed. The PDF is stored
 * encrypted and its SHA-256 is kept in the database, so a later change to it can be seen.
 */
class DocumentSigning
{
    /** The PNG of the signature, at most (bytes). */
    public const SIGNATURE_MAX_BYTES = 500 * 1024;

    /**
     * @param  array<int, string>  $formKeys  "lib:<key>" / "tpl:<id>"
     * @param  string  $signer  "patient" or "rep:<id>"
     * @param  array<int, bool>  $consents  consent type id => given (true) or refused (false)
     * @param  string  $signature  the signature drawn on the screen: "data:image/png;base64,..."
     * @param  SignatureRequest|null  $remote  "Firma a distanza": the link that was used (null: in the practice)
     */
    public static function sign(Patient $patient, array $formKeys, string $signer, array $consents, string $signature, ?SignatureRequest $remote = null): SignedDocument
    {
        $png = self::signaturePng($signature);
        if ($png === null) {
            throw new InvalidArgumentException('Firma non valida.');
        }

        $representative = FormDocuments::representative($patient, $signer);
        $types = ConsentType::query()->whereKey(array_keys($consents))->ordered()->get();
        // The choices also cross the SI / NO boxes of the forms ({{consenso.<key>}}).
        $choices = $types->filter(fn (ConsentType $type) => filled($type->key))
            ->mapWithKeys(fn (ConsentType $type) => [$type->key => (bool) $consents[$type->id]])->all();
        $documents = FormDocuments::filled($formKeys, $patient, $representative, $choices);
        if ($documents === []) {
            throw new InvalidArgumentException('Nessun documento da firmare.');
        }

        $signerName = FormDocuments::signerLabel($patient, $representative);
        $consentRows = $types->map(fn (ConsentType $type) => [
            'id' => $type->id,
            'name' => $type->name,
            'granted' => (bool) $consents[$type->id],
        ])->values()->all();

        $now = now();
        $request = request();
        $ip = $request?->ip();
        $userAgent = $request ? Str::limit((string) $request->userAgent(), 500, '') : null;

        // What was signed: the texts, who signed and the answers to the consents.
        $contentHash = hash('sha256', json_encode([
            'documents' => collect($documents)->map(fn (array $document) => ['name' => $document['name'], 'html' => $document['html']])->all(),
            'signer' => $signerName,
            'consents' => $consentRows,
        ], JSON_UNESCAPED_UNICODE));

        $local = $now->copy()->setTimezone(config('gestionale.timezone'));
        $pdf = FormDocuments::pdf(
            collect($documents)->map(fn (array $document) => ['name' => $document['name'], 'html' => $document['html']])->all(),
            $signerName,
            [
                'image' => base64_encode($png),
                'date' => $local->format('d/m/Y'),
                'summary' => [
                    'Documenti' => collect($documents)->pluck('name')->join(', '),
                    'Firmatario' => $signerName,
                    'Consensi' => collect($consentRows)->map(fn (array $row) => $row['name'].': '.($row['granted'] ? 'acconsente' : 'non acconsente'))->join("\n") ?: '-',
                    'Data e ora' => $local->format('d/m/Y H:i:s').' ('.$local->format('T').')',
                    ...($remote
                        ? [
                            'Tipo di firma' => 'Firma elettronica semplice a distanza: firma autografa tracciata sullo schermo, tramite link personale e verifica della data di nascita del paziente',
                            'Link inviato da' => ($remote->sender?->getFilamentName() ?? '-').' il '.$remote->created_at->copy()->setTimezone(config('gestionale.timezone'))->format('d/m/Y H:i'),
                            'Link inviato a' => SignatureRequest::CHANNELS[$remote->channel].': '.$remote->recipient,
                        ]
                        : [
                            'Tipo di firma' => 'Firma elettronica semplice: firma autografa tracciata sullo schermo in studio',
                            'Raccolta da' => (string) (auth()->user()?->getFilamentName() ?? '-'),
                        ]),
                    'Indirizzo IP' => (string) ($ip ?? '-'),
                    'Dispositivo' => (string) ($userAgent ?: '-'),
                    'Impronta del testo firmato (SHA-256)' => $contentHash,
                ],
            ],
        );

        $path = SignedDocument::FOLDER.'/'.Str::random(40);
        SignedDocument::disk()->put($path, Crypt::encrypt($pdf));

        try {
            return DB::transaction(function () use ($patient, $signer, $signerName, $documents, $consentRows, $path, $pdf, $contentHash, $now, $ip, $userAgent, $remote): SignedDocument {
                $document = SignedDocument::create([
                    'patient_id' => $patient->getKey(),
                    'signer' => $signer,
                    'signer_name' => $signerName,
                    'forms' => collect($documents)->map(fn (array $document) => ['key' => $document['key'], 'name' => $document['name']])->all(),
                    'consents' => $consentRows,
                    'pdf_path' => $path,
                    'pdf_size' => strlen($pdf),
                    'content_hash' => $contentHash,
                    'pdf_hash' => hash('sha256', $pdf),
                    'signed_at' => $now,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                    'created_by' => $remote ? $remote->sent_by : auth()->id(),
                ]);

                $remote?->forceFill(['signed_document_id' => $document->id])->save();

                // The consents of the "Consensi" tab: given, or revoked when refused.
                foreach ($consentRows as $row) {
                    $consent = PatientConsent::firstOrNew(['patient_id' => $patient->getKey(), 'consent_type_id' => $row['id']]);

                    if ($row['granted']) {
                        $consent->fill(['granted_at' => $now, 'revoked_at' => null, 'signed_document_id' => $document->id])->save();
                    } elseif ($consent->exists && $consent->isGranted()) {
                        $consent->fill(['revoked_at' => $now, 'signed_document_id' => $document->id])->save();
                    }
                }

                AccessLog::record('document_signed', $patient, [
                    'forms' => collect($documents)->pluck('name')->all(),
                    'signer' => str_starts_with($signer, 'rep:') ? 'representative' : 'patient',
                    'where' => $remote ? 'remote' : 'practice',
                ]);

                return $document;
            });
        } catch (Throwable $exception) {
            SignedDocument::disk()->delete($path);

            throw $exception;
        }
    }

    /** The PNG of a signature drawn on the screen, or null if it is not a valid one. */
    public static function signaturePng(?string $dataUrl): ?string
    {
        if (! is_string($dataUrl) || ! str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return null;
        }

        $png = base64_decode(substr($dataUrl, strlen('data:image/png;base64,')), true);
        if ($png === false || $png === '' || strlen($png) > self::SIGNATURE_MAX_BYTES) {
            return null;
        }

        $size = @getimagesizefromstring($png);

        return $size !== false && ($size['mime'] ?? null) === 'image/png' && $size[0] >= 50 && $size[1] >= 20 && $size[0] <= 3000 && $size[1] <= 2000
            ? $png
            : null;
    }
}
