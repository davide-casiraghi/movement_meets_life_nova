<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\PatientDataRequestMail;
use App\Models\AccessLog;
use App\Models\GestionaleMember;
use App\Models\Patient;
use App\Models\PatientDataRequest;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use App\Services\Gestionale\PatientDataRequests;
use Tests\TestCase;

/** "Chiedi dati al paziente": a link by email or WhatsApp to fill in codice fiscale and address. */
class PatientDataRequestTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);

        $this->patient = Patient::factory()->create([
            'first_name' => 'Mario', 'last_name' => 'Rossi', 'email' => 'mario@example.test', 'mobile' => '333 123 4567',
            'fiscal_code' => null, 'address' => null, 'city' => null, 'province' => null, 'postal_code' => null,
            'sex' => 'M', 'birth_city' => null, 'birth_province' => null,
        ]);
    }

    private function page()
    {
        return Livewire::test(ViewPatient::class, ['record' => $this->patient->getRouteKey()]);
    }

    /** Sends by email and returns the token of the link. */
    private function sendByEmail(): string
    {
        Mail::fake();
        $this->page()
            ->call('sendPatientDataRequest', 'email', "Ciao Mario,\n\nmi servono i tuoi dati.", 'I tuoi dati')
            ->assertNotified('Richiesta inviata per email a mario@example.test')
            ->assertReturned('');

        $url = null;
        Mail::assertSent(PatientDataRequestMail::class, function (PatientDataRequestMail $mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('mario@example.test') && $mail->customSubject === 'I tuoi dati' && str_contains($mail->body, 'mi servono');
        });

        return basename(parse_url($url, PHP_URL_PATH));
    }

    #[Test]
    public function theButtonIsNextToAggiornaDatiPazienteAndProposesAMessage(): void
    {
        $this->page()->assertSee(['Chiedi dati al paziente', 'Aggiorna dati paziente', 'Chiedi i dati per la fattura']);

        $proposed = $this->page()->instance()->patientDataMessage();
        $this->assertStringStartsWith('Ciao Mario,', $proposed['message']);
        $this->assertStringContainsString('luogo di nascita', $proposed['message']);
        $this->assertStringContainsString('codice fiscale', $proposed['message']);
        $this->assertSame('Completa i tuoi dati per la fattura', $proposed['subject']);
    }

    #[Test]
    public function thePatientFillsInTheDataWithTheLinkOnce(): void
    {
        $token = $this->sendByEmail();

        $request = PatientDataRequest::sole();
        $this->assertSame(['email', hash('sha256', $token)], [$request->channel, $request->token_hash]);
        $this->assertTrue(AccessLog::where('event', 'patient_data_requested')->where('subject_id', $this->patient->id)->exists());
        $this->assertStringContainsString('Completa i tuoi dati', (new PatientDataRequestMail('Oggetto', 'Ciao', 'https://example.test/x', 7))->render());

        // The page shows only the first name, the fields are empty.
        $this->get(route('patient-data.show', $token))->assertOk()
            ->assertSee(['Ciao Mario', 'Codice fiscale', 'Data di nascita', 'GG/MM/AAAA', 'Luogo di nascita', 'Comune di nascita', 'Roma (RM)', 'Sistema Tessera Sanitaria', 'No, mi oppongo', 'Come preferisci essere contattato?', 'Chiamata telefonica', 'Invia i miei dati'])
            ->assertDontSee(['Mario Rossi', 'Rossi Mario', 'mario@example.test'])
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertTrue(AccessLog::where('event', 'patient_data_opened')->exists());

        // Wrong data: the messages, nothing saved.
        $this->post(route('patient-data.submit', $token), ['fiscal_code' => 'ABC', 'address_country' => 'IT', 'address' => '', 'city' => 'Milano', 'province' => 'Milano', 'postal_code' => '201'])
            ->assertSessionHasErrors(['fiscal_code', 'birth_date', 'birth_abroad', 'address', 'province', 'postal_code']);
        $this->assertNull($this->patient->fresh()->fiscal_code);

        // The codice fiscale (Roma, 1 January 1980, male) must match date, place of birth and sex.
        $valid = ['fiscal_code' => 'rssmra80a01h501u', 'birth_date' => '01/01/1980', 'birth_abroad' => '0', 'birth_place' => 'Roma (RM)',
            'address_country' => 'IT', 'address' => ' Via Roma 10 ', 'city' => 'Milano', 'province' => 'mi', 'postal_code' => '20121', 'ts_transmission' => '0', 'contact_preference' => 'whatsapp'];
        foreach ([
            ['birth_abroad' => '1', 'birth_country' => 'Francia'],          // abroad, but an Italian code
            ['birth_place' => 'Samone'],                                     // two municipalities with this name
            ['birth_place' => ''],                                           // missing
        ] as $wrong) {
            $this->post(route('patient-data.submit', $token), $wrong + $valid)->assertSessionHasErrors();
        }
        $this->assertNull($this->patient->fresh()->fiscal_code);
        $this->post(route('patient-data.submit', $token), ['birth_date' => '02/01/1980'] + $valid)
            ->assertSessionHasErrors(['fiscal_code' => 'Il codice fiscale non corrisponde alla data di nascita indicata.']);
        $this->post(route('patient-data.submit', $token), ['birth_place' => 'Torino (TO)'] + $valid)
            ->assertSessionHasErrors(['fiscal_code' => 'Il codice fiscale non corrisponde al comune di nascita indicato.']);

        $this->post(route('patient-data.submit', $token), ['birth_place' => 'roma'] + $valid)->assertOk()->assertSee('Grazie, Mario!');

        $patient = $this->patient->fresh();
        // "No, mi oppongo": no transmission to the Sistema TS.
        $this->assertFalse($this->patient->fresh()->ts_transmission);
        $this->assertSame(\App\Enums\ContactPreference::WhatsApp, $this->patient->fresh()->contact_preference);
        $this->assertSame(['RSSMRA80A01H501U', '1980-01-01', 'Roma', 'RM', 'Via Roma 10', 'Milano', 'MI', '20121'], [$patient->fiscal_code, $patient->birth_date->format('Y-m-d'), $patient->birth_city, $patient->birth_province, $patient->address, $patient->city, $patient->province, $patient->postal_code]);
        // Encrypted in the database.
        $this->assertStringNotContainsString('RSSMRA', DB::table('patients')->where('id', $patient->id)->value('fiscal_code'));
        // The log has which fields changed, not the values.
        $log = AccessLog::where('event', 'patient_data_completed')->sole();
        $this->assertStringNotContainsString('RSSMRA', json_encode($log->properties));

        // Used: the link does not work any more.
        $this->assertNotNull($request->fresh()->completed_at);
        $this->get(route('patient-data.show', $token))->assertOk()->assertSee('Link non valido');
        $this->post(route('patient-data.submit', $token), ['fiscal_code' => 'X'])->assertRedirect(route('patient-data.show', $token));
    }

    #[Test]
    public function whatsappReturnsTheMessageWithTheLink(): void
    {
        $url = $this->page()->instance()->sendPatientDataRequest('whatsapp', 'Ciao Mario, mi servono i tuoi dati.');

        $this->assertStringStartsWith('https://wa.me/393331234567?text=', $url);
        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString('Ciao Mario, mi servono i tuoi dati.', $text);
        $this->assertMatchesRegularExpression('#/dati-paziente/[A-Za-z0-9]{64}#', $text);
        $this->assertSame('whatsapp', PatientDataRequest::sole()->channel);
    }

    #[Test]
    public function anExpiredLinkOrAMissingContactIsRefused(): void
    {
        $token = $this->sendByEmail();
        $this->travel(PatientDataRequest::DAYS + 1)->days();
        $this->get(route('patient-data.show', $token))->assertSee('Link non valido');

        $this->patient->update(['email' => null, 'mobile' => null]);
        $this->page()->call('sendPatientDataRequest', 'email', 'Ciao', 'Oggetto')->assertNotified('Il paziente non ha un indirizzo email')->assertReturned(null);
        $this->page()->call('sendPatientDataRequest', 'whatsapp', 'Ciao')->assertNotified('Il paziente non ha un cellulare valido');
        $this->assertSame(1, PatientDataRequest::count());
    }

    #[Test]
    public function anAccountantCannotSendIt(): void
    {
        $accountant = User::factory()->create();
        GestionaleMember::create(['user_id' => $accountant->id, 'role' => GestionaleMember::ACCOUNTANT, 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'accepted_at' => now()]);
        $this->actingAs($accountant->fresh());

        $this->page()->assertDontSee('Chiedi dati al paziente')->call('sendPatientDataRequest', 'email', 'Ciao', 'Oggetto')->assertForbidden();
        $this->assertSame(0, PatientDataRequest::count());
    }

    #[Test]
    public function theCodiceFiscaleIsCheckedAgainstTheBirthData(): void
    {
        $date = new \DateTime('1980-01-01');
        // Omocodia (digits replaced by letters) is read as the digits.
        $this->assertSame('H501', \App\Support\CodiceFiscale::birthData('RSSMRA80A01H50MM')['place']);
        // A woman: day + 40.
        $this->assertSame(['day' => 1, 'female' => true], array_intersect_key(\App\Support\CodiceFiscale::birthData('RSSMRA80A41H501Y'), ['day' => 1, 'female' => 1]));
        $this->assertNull(\App\Support\CodiceFiscale::birthMismatch('RSSMRA80A41H501Y', $date, 'H501', true));
        $this->assertNotNull(\App\Support\CodiceFiscale::birthMismatch('RSSMRA80A41H501Y', $date, 'H501', false));
        // Born abroad: a Z code.
        $this->assertNull(\App\Support\CodiceFiscale::birthMismatch('RSSMRA80A01Z110B', $date, 'Z'));
        $this->assertSame('Il codice fiscale indica una nascita all’estero, non in Italia.', \App\Support\CodiceFiscale::birthMismatch('RSSMRA80A01Z110B', $date, 'H501'));
        // A municipality not in the current list (merged or abolished): only date and sex.
        $this->assertNull(\App\Support\CodiceFiscale::birthMismatch('RSSMRA80A01L371Z', $date, null));
    }

    #[Test]
    public function theEmailIsAskedWhenMissing(): void
    {
        $this->patient->update(['email' => null]);
        $this->assertStringContainsString('e la tua email', PatientDataRequests::defaultMessage($this->patient));
        $url = PatientDataRequests::send($this->patient, 'whatsapp', 'Ciao');
        preg_match('#/dati-paziente/([A-Za-z0-9]{64})#', rawurldecode($url), $match);
        $token = $match[1];

        $this->get(route('patient-data.show', $token))->assertOk()->assertSee(['Email', 'nome@esempio.it']);
        $valid = ['fiscal_code' => 'RSSMRA80A01H501U', 'birth_date' => '1980-01-01', 'birth_abroad' => '0', 'birth_place' => 'Roma (RM)',
            'address_country' => 'IT', 'address' => 'Via Roma 10', 'city' => 'Milano', 'province' => 'MI', 'postal_code' => '20121', 'ts_transmission' => '1', 'contact_preference' => 'email'];
        $this->post(route('patient-data.submit', $token), $valid)->assertSessionHasErrors(['email' => 'Scrivi la tua email.']);
        $this->post(route('patient-data.submit', $token), $valid + ['email' => 'non-valida'])->assertSessionHasErrors('email');
        $this->post(route('patient-data.submit', $token), $valid + ['email' => ' mario@example.test '])->assertOk();
        $this->assertSame('mario@example.test', $this->patient->fresh()->email);
    }

    #[Test]
    public function theEmailIsNotAskedNorChangedWhenThereIsOne(): void
    {
        $this->assertStringNotContainsString('email', PatientDataRequests::defaultMessage($this->patient));
        $data = PatientDataRequests::validate($this->patient, ['fiscal_code' => 'RSSMRA80A01H501U', 'birth_date' => '1980-01-01', 'birth_abroad' => '0', 'birth_place' => 'Roma (RM)',
            'address_country' => 'IT', 'address' => 'Via Roma 10', 'city' => 'Milano', 'province' => 'MI', 'postal_code' => '20121', 'email' => 'altro@example.test', 'ts_transmission' => '1', 'contact_preference' => 'any']);
        $this->assertArrayNotHasKey('email', $data);
    }
}
