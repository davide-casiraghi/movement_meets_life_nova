<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\SignatureRequestMail;
use App\Mail\SignedDocumentMail;
use App\Models\ConsentType;
use App\Models\Patient;
use App\Models\SignatureRequest;
use App\Models\SignedDocument;
use App\Models\User;
use App\Services\Gestionale\DocumentSigning;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Scheda paziente > Consensi: "Firma a distanza" (link by email / WhatsApp) and the copy of the signed documents. */
class FirmaADistanzaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        Storage::fake(SignedDocument::DISK);
        Mail::fake();

        $this->user = User::factory()->create();
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->user);
    }

    private function page(Patient $patient)
    {
        return Livewire::withQueryParams(['tab' => 'consensi'])->test(ViewPatient::class, ['record' => $patient->getRouteKey()]);
    }

    private function patient(array $attributes = []): Patient
    {
        return Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'birth_date' => '1980-05-02', 'email' => 'mario@example.com', 'mobile' => '333 1234567', ...$attributes]);
    }

    private static function signature(): string
    {
        $image = imagecreatetruecolor(900, 300);
        imageline($image, 100, 200, 700, 120, imagecolorallocate($image, 255, 255, 255));
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    /** A link as sent by the physiotherapist: [request, token]. */
    private function issue(Patient $patient, string $signer = 'patient'): array
    {
        return SignatureRequest::issue($patient, [['key' => 'lib:gdpr', 'name' => 'GDPR - Consenso al trattamento dei dati personali e sensibili']], $signer, 'email', 'mario@example.com');
    }

    #[Test]
    public function theDocumentsAreSentByEmailWithAPersonalLink(): void
    {
        $patient = $this->patient();

        $this->page($patient)
            ->assertSee(['Firma il primo documento', 'Invia da firmare a distanza'])
            ->callAction('sendForSignature', ['forms' => ['lib:gdpr', 'lib:informed_consent'], 'signer' => 'patient', 'channel' => 'email'])
            ->assertHasNoActionErrors()
            ->assertNotified('Documenti inviati per email')
            ->assertSee(['In attesa di firma', 'Inviato via Email a mario@example.com', 'Annulla']);

        $request = SignatureRequest::sole();
        $this->assertTrue($request->isPending());
        $this->assertSame(['lib:gdpr', 'lib:informed_consent'], array_column($request->forms, 'key'));
        $this->assertSame($this->user->id, $request->sent_by);
        $this->assertSame(64, strlen($request->token_hash));

        Mail::assertSent(SignatureRequestMail::class, function (SignatureRequestMail $mail) {
            $html = $mail->render();

            return $mail->hasTo('mario@example.com')
                && str_contains($html, 'Leggi e firma')
                && str_contains($html, 'GDPR - Consenso al trattamento dei dati personali e sensibili')
                && preg_match('#/firma/[A-Za-z0-9]{64}#', $html);
        });
        $this->assertDatabaseHas('access_logs', ['event' => 'signature_requested', 'subject_id' => $patient->id]);
    }

    #[Test]
    public function withWhatsappTheMessageIsReadyToBeSent(): void
    {
        $patient = $this->patient();

        $this->page($patient)
            ->callAction('sendForSignature', ['forms' => ['lib:gdpr'], 'signer' => 'patient', 'channel' => 'whatsapp'])
            ->assertNotified('Messaggio WhatsApp pronto');

        $this->assertSame('393331234567', SignatureRequest::sole()->recipient);
        Mail::assertNothingSent();

        // The message, in first person (no name of the studio).
        $text = rawurldecode(\Illuminate\Support\Str::after(\App\Services\Gestionale\RemoteSigning::send($patient, ['lib:gdpr'], 'patient', 'whatsapp'), '?text='));
        $this->assertStringContainsString("ti chiederei di leggere e firmare questi documenti: ", $text);
        $this->assertStringNotContainsString('ti chiede di', $text);
    }

    #[Test]
    public function withoutTheDateOfBirthOrTheEmailNothingIsSent(): void
    {
        $this->page($this->patient(['birth_date' => null]))
            ->callAction('sendForSignature', ['forms' => ['lib:gdpr'], 'signer' => 'patient', 'channel' => 'email'])
            ->assertNotified('Inserisci la data di nascita del paziente: serve per aprire il link');

        $this->page($this->patient(['email' => null]))
            ->callAction('sendForSignature', ['forms' => ['lib:gdpr'], 'signer' => 'patient', 'channel' => 'email'])
            ->assertNotified('Chi firma non ha un indirizzo email');

        $this->assertSame(0, SignatureRequest::count());
    }

    #[Test]
    public function thePatientSignsFromTheLinkAndGetsTheCopy(): void
    {
        $patient = $this->patient();
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        $informed = ConsentType::where('key', 'informed_consent')->firstOrFail();
        $marketing = ConsentType::where('key', 'marketing')->firstOrFail();
        $reminders = ConsentType::where('key', ConsentType::APPOINTMENT_REMINDERS)->firstOrFail();
        [$request, $token] = $this->issue($patient);
        auth()->logout();

        // Date of birth first: nothing of the documents before.
        $this->get(route('signature.show', ['token' => $token]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee(['Ciao Mario', 'Data di nascita'])
            ->assertDontSee('GDPR - Consenso');

        $this->post(route('signature.verify', ['token' => $token]), ['birth_date' => '01/01/1981'])->assertSessionHasErrors('birth_date');
        $this->assertSame(1, $request->fresh()->failed_attempts);

        // Written GG/MM/AAAA, whatever the language of the browser.
        $this->post(route('signature.verify', ['token' => $token]), ['birth_date' => '02/05/1980'])->assertRedirect(route('signature.show', ['token' => $token]));

        $this->get(route('signature.show', ['token' => $token]))
            ->assertOk()
            ->assertSee(['Documenti da firmare', 'GDPR - Consenso al trattamento dei dati personali e sensibili', 'Rossi Mario', 'Informativa privacy', 'Promemoria appuntamenti', 'Acconsento', 'Non acconsento', 'Ho letto i documenti']);

        // Missing choices, signature and "Ho letto": nothing is signed.
        $this->post(route('signature.submit', ['token' => $token]), ['consents' => [$privacy->id => 'granted']])
            ->assertSessionHasErrors(["consents.{$informed->id}", 'signature', 'read']);
        $this->assertSame(0, SignedDocument::count());

        $this->post(route('signature.submit', ['token' => $token]), [
            'consents' => [$privacy->id => 'granted', $informed->id => 'granted', $marketing->id => 'denied', $reminders->id => 'granted'],
            'signature' => self::signature(),
            'read' => '1',
        ])->assertOk()->assertSee(['Grazie, Mario!', 'Riceverai una copia per email.', 'Scarica la copia firmata']);

        $document = SignedDocument::sole();
        $this->assertSame($this->user->id, $document->created_by);
        $this->assertSame($document->id, $request->fresh()->signed_document_id);
        $this->assertTrue($patient->consents()->where('consent_type_id', $privacy->id)->sole()->isGranted());
        // "Promemoria appuntamenti" chosen by the patient: the automatic reminders are on (with an email).
        $this->assertSame(filled($patient->email), $patient->fresh()->auto_reminders);
        $this->assertDatabaseHas('access_logs', ['event' => 'document_signed', 'subject_id' => $patient->id, 'user_id' => null]);

        // The summary page says it was signed at a distance.
        $pdf = Crypt::decrypt(Storage::disk(SignedDocument::DISK)->get($document->pdf_path));
        $this->assertStringStartsWith('%PDF', $pdf);

        Mail::assertSent(SignedDocumentMail::class, fn (SignedDocumentMail $mail) => $mail->hasTo('mario@example.com')
            && count($mail->attachments()) === 1
            && str_contains($mail->render(), 'in allegato trovi la copia dei documenti che hai firmato'));

        // The copy can be downloaded once, in the browser that signed.
        $this->get(route('signature.download', ['token' => $token]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('signature.download', ['token' => $token]))->assertNotFound();

        // The link works once.
        $this->get(route('signature.show', ['token' => $token]))->assertSee('Link non valido');

        // In the gestionale: signed at a distance.
        $this->actingAs($this->user);
        $this->page($patient)
            ->assertSee(['Documenti firmati', 'a distanza, link inviato da', 'Invia copia'])
            ->assertDontSee('In attesa di firma');
    }

    #[Test]
    public function theSummaryOfARemoteSignatureSaysHowItWasSigned(): void
    {
        $patient = $this->patient();
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        [$request] = $this->issue($patient);

        $summary = null;
        \Illuminate\Support\Facades\View::composer('pdf.forms', function ($view) use (&$summary) {
            $summary = $view->getData()['signature']['summary'] ?? null;
        });
        DocumentSigning::sign($patient, ['lib:gdpr'], 'patient', [$privacy->id => true], self::signature(), $request);

        $this->assertStringStartsWith('Firma elettronica semplice a distanza', $summary['Tipo di firma']);
        $this->assertSame('Email: mario@example.com', $summary['Link inviato a']);
        $this->assertStringStartsWith($this->user->getFilamentName().' il ', $summary['Link inviato da']);
        $this->assertArrayNotHasKey('Raccolta da', $summary);
    }

    #[Test]
    public function aCancelledOrExpiredLinkDoesNotWork(): void
    {
        $patient = $this->patient();
        [$request, $token] = $this->issue($patient);

        $this->page($patient)->call('cancelSignatureRequest', $request->id)->assertNotified('Richiesta di firma annullata')->assertDontSee('In attesa di firma');
        $this->assertNull(SignatureRequest::findByToken($token));
        $this->get(route('signature.show', ['token' => $token]))->assertSee('Link non valido');

        [, $expired] = $this->issue($patient);
        $this->travel(SignatureRequest::DAYS + 1)->days();
        $this->assertNull(SignatureRequest::findByToken($expired));
    }

    #[Test]
    public function aCopyIsSentAfterSigningInThePracticeAndOnRequest(): void
    {
        $patient = $this->patient();
        $privacy = ConsentType::where('key', 'privacy_notice')->firstOrFail();
        $data = ['forms' => ['lib:gdpr'], 'signer' => 'patient', 'signature' => self::signature(), 'send_copy' => true];
        foreach (ConsentType::where('is_active', true)->pluck('id') as $id) {
            $data["consent_{$id}"] = 'granted';
        }

        $this->page($patient)
            ->mountAction('signDocument')
            ->setActionData($data)
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified();

        Mail::assertSent(SignedDocumentMail::class, 1);
        $document = SignedDocument::sole();

        $this->page($patient)
            ->callAction('sendSignedCopy', ['email' => 'altro@example.com'], ['document' => $document->id])
            ->assertHasNoActionErrors()
            ->assertNotified('Copia inviata a altro@example.com');

        Mail::assertSent(SignedDocumentMail::class, fn (SignedDocumentMail $mail) => $mail->hasTo('altro@example.com'));
        $this->assertDatabaseHas('access_logs', ['event' => 'signed_document_sent', 'subject_id' => $document->id]);
        $this->assertTrue($patient->consents()->where('consent_type_id', $privacy->id)->sole()->isGranted());
    }
}
