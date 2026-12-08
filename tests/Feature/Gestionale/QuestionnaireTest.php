<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\QuestionnaireMail;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\Scales\RolandMorrisResult;
use App\Models\QuestionnaireRequest;
use App\Models\User;
use App\Scales\RolandMorris;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** "Invia questionario": link by email or WhatsApp, date of birth, filled in without logging in. */
class QuestionnaireTest extends TestCase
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
            'first_name' => 'Mario', 'last_name' => 'Rossi', 'birth_date' => '1980-01-15',
            'email' => 'mario@example.test', 'mobile' => '333 123 4567', 'allergies' => 'Lattice',
        ]);
    }

    private function page()
    {
        return Livewire::withQueryParams(['tab' => 'valutazioni'])->test(ViewPatient::class, ['record' => $this->patient->getRouteKey()]);
    }

    /** Sends by email and returns the token of the link. */
    private function sendByEmail(string $sheet = 'roland_morris'): string
    {
        Mail::fake();
        // '' (not null): sent, so the popup of the preview closes.
        $this->page()->call('sendQuestionnaire', $sheet, 'email')->assertNotified('Questionario inviato per email')->assertReturned('');

        $url = null;
        Mail::assertSent(QuestionnaireMail::class, function (QuestionnaireMail $mail) use (&$url) {
            $url = $mail->url;

            return $mail->hasTo('mario@example.test') && $mail->firstName === 'Mario';
        });

        return basename(parse_url($url, PHP_URL_PATH));
    }

    #[Test]
    public function theEmailHasOnlyTheLinkAndTheRequestIsLogged(): void
    {
        $token = $this->sendByEmail();

        $request = QuestionnaireRequest::sole();
        $this->assertSame(['roland_morris', 'email'], [$request->scale_key, $request->channel]);
        $this->assertSame(hash('sha256', $token), $request->token_hash);
        $this->assertTrue($request->expires_at->isSameDay(now()->addDays(QuestionnaireRequest::DAYS)));
        $this->assertTrue(AccessLog::where('event', 'questionnaire_sent')->where('subject_id', $this->patient->id)->exists());

        $html = (new QuestionnaireMail('Mario', 'Studio', 'https://example.test/questionario/x', 7))->render();
        $this->assertStringContainsString('Compila il questionario', $html);
        $this->assertStringNotContainsString('Roland', $html);
    }

    #[Test]
    public function whatsappReturnsTheMessageWithTheLink(): void
    {
        $url = $this->page()->instance()->sendQuestionnaire('roland_morris', 'whatsapp');

        $this->assertStringStartsWith('https://wa.me/393331234567?text=', $url);
        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString('Ciao Mario', $text);
        $this->assertStringContainsString('/questionario/', $text);
        $this->assertStringNotContainsString('Roland', $text);
        $this->assertSame('whatsapp', QuestionnaireRequest::sole()->channel);
    }

    #[Test]
    public function theMessageIsProposedAndCanBeChangedBeforeSending(): void
    {
        // The proposed message: greeting and why the questionnaire, no name of the questionnaire.
        $messages = collect($this->page()->instance()->questionnaireSheets())->firstWhere('key', 'roland_morris')['messages'];
        $this->assertSame(['first', 'another', 'followup'], array_keys($messages));
        $this->assertSame(['first' => 'Primo questionario', 'another' => 'Altro questionario', 'followup' => 'Follow up'], $this->page()->instance()->questionnaireContacts()['messageTypes']);
        $proposed = $messages['first'];
        $this->assertStringStartsWith('Ciao Mario,', $proposed);
        $this->assertStringContainsString('prima della nostra sessione ti chiedo di compilare un breve questionario', $proposed);
        $this->assertStringContainsString('capire da dove partiamo, a fissare insieme gli obiettivi e a monitorare i tuoi miglioramenti', $proposed);
        // The time of the sheet, before the greeting.
        $this->assertStringContainsString("Per compilarlo servono circa 5 minuti.\n\nGrazie e a presto", $proposed);
        $this->assertStringContainsString('servono circa 10 minuti.', collect($this->page()->instance()->questionnaireSheets())->firstWhere('key', 'sf36')['messages']['first']);
        // "Altro questionario" and "Follow up", with the same time and greeting.
        $this->assertStringContainsString('ti invio anche questo questionario', $messages['another']);
        $this->assertStringContainsString('prima della nostra ultima sessione ti chiedo di compilare di nuovo questo questionario', $messages['followup']);
        $this->assertStringContainsString('valutare insieme i cambiamenti', $messages['followup']);
        foreach ($messages as $message) {
            $this->assertStringStartsWith('Ciao Mario,', $message);
            $this->assertStringContainsString("Per compilarlo servono circa 5 minuti.\n\nGrazie e a presto", $message);
        }

        // By email: the message changed, then the button with the link.
        Mail::fake();
        // Only "Questionario da compilare": no name of the studio at the end.
        $this->assertSame('Questionario da compilare', $this->page()->instance()->questionnaireContacts()['subject']);
        $this->page()->call('sendQuestionnaire', 'roland_morris', 'email', "Ciao Mario,\n\nci vediamo giovedì: compila questo prima, grazie!", 'Prima della seduta di giovedì')
            ->assertNotified('Questionario inviato per email');
        Mail::assertSent(QuestionnaireMail::class, function (QuestionnaireMail $mail) {
            $html = $mail->render();

            return $mail->envelope()->subject === 'Prima della seduta di giovedì'
                && str_contains($html, 'ci vediamo giovedì: compila questo prima, grazie!')
                && str_contains($html, 'Compila il questionario')
                && ! str_contains($html, 'da dove partiamo');
        });

        // On WhatsApp: the message changed, then the link.
        $url = $this->page()->instance()->sendQuestionnaire('roland_morris', 'whatsapp', 'Ciao Mario, a giovedì!');
        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringStartsWith("Ciao Mario, a giovedì!\n\nCompila il questionario qui: ", $text);
        $this->assertStringContainsString('/questionario/', $text);

        // An empty message is not sent.
        $this->page()->call('sendQuestionnaire', 'roland_morris', 'email', '   ')->assertNotified('Scrivi il messaggio');
        $this->page()->call('sendQuestionnaire', 'roland_morris', 'email', 'Ciao', ' ')->assertNotified('Scrivi l’oggetto dell’email');
        $this->assertSame(2, QuestionnaireRequest::count());
    }

    #[Test]
    public function itCannotBeSentWithoutBirthDateOrContacts(): void
    {
        $this->patient->update(['birth_date' => null]);
        $this->page()->call('sendQuestionnaire', 'roland_morris', 'email')
            ->assertNotified('Inserisci la data di nascita del paziente: serve per aprire il questionario');

        $this->patient->update(['birth_date' => '1980-01-15', 'email' => null, 'mobile' => null]);
        $this->page()->call('sendQuestionnaire', 'roland_morris', 'email')->assertNotified('Il paziente non ha un indirizzo email')->assertReturned(null);
        $this->page()->call('sendQuestionnaire', 'roland_morris', 'whatsapp')->assertNotified('Il paziente non ha un cellulare valido');
        // A scale that does not exist or is not "Compilabile dal paziente".
        $this->page()->call('sendQuestionnaire', 'aifi', 'whatsapp')->assertNotified('Scheda non trovata');
        \App\Scales\Scales::setPatientFillable('achilles', false);
        $this->page()->call('sendQuestionnaire', 'achilles', 'whatsapp')->assertNotified('Scheda non trovata');

        $this->assertSame(0, QuestionnaireRequest::count());
    }

    #[Test]
    public function thePatientConfirmsTheBirthDateAndFillsInTheQuestionnaire(): void
    {
        $token = $this->sendByEmail();
        auth()->logout();

        // Only the first name before the date of birth.
        $this->get("/questionario/{$token}")->assertOk()
            ->assertSee(['Ciao Mario', 'Data di nascita'])
            ->assertDontSee(['Rossi', 'Roland', 'Lattice', '1980'])
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->post("/questionario/{$token}/verifica", ['birth_date' => '1980-02-15'])->assertSessionHasErrors('birth_date');
        $this->assertSame(1, QuestionnaireRequest::sole()->failed_attempts);
        $this->post("/questionario/{$token}", ['answers' => ['q1' => 'si']])->assertRedirect("/questionario/{$token}");

        $this->post("/questionario/{$token}/verifica", ['birth_date' => '1980-01-15'])->assertRedirect("/questionario/{$token}");
        $this->get("/questionario/{$token}")->assertOk()
            ->assertSee(['Roland and Morris Disability Questionnaire', 'Resto a casa per la maggior parte del tempo'])
            ->assertDontSee(['Rossi', 'Lattice']);

        // Only the questionnaire: the part of the physiotherapist is never on the page.
        $this->get("/questionario/{$token}")->assertDontSee(['Parte del terapista', 'Totale:', 'Osservazioni', 'INTERPRETAZIONE', 'Interpretazione', 'Lombalgia']);

        // All the answers are required, and must be among the options.
        $keys = RolandMorris::questionKeys();
        $this->post("/questionario/{$token}", ['answers' => array_fill_keys(array_slice($keys, 1), 'si')])->assertSessionHasErrors(['answers' => 'Rispondi a tutte le domande.']);
        $this->post("/questionario/{$token}", ['answers' => array_fill_keys($keys, 'forse')])->assertSessionHasErrors(['answers' => 'Alcune risposte non sono valide: controllale e invia di nuovo.']);
        $this->assertSame(0, RolandMorrisResult::count());

        $answers = array_fill_keys($keys, 'no');
        foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $key) {
            $answers[$key] = 'si';
        }
        $this->post("/questionario/{$token}", ['answers' => $answers + ['q99' => 'si', 'notes' => 'x']])->assertOk()->assertSee('Grazie, Mario!');

        $result = RolandMorrisResult::sole();
        $this->assertSame('Roland and Morris Disability Questionnaire (compilato dal paziente)', $result->title());
        $this->assertSame($this->patient->id, $result->patient_id);
        $this->assertSame($answers, $result->answers());
        $this->assertSame(5, $result->total());
        $this->assertNull($result->interpretation());
        $this->assertNull($result->notes);
        $this->assertNull($result->created_by);
        // Encrypted in the database.
        $this->assertNotSame('si', \Illuminate\Support\Facades\DB::table('scale_roland_morris')->value('q1'));

        $request = QuestionnaireRequest::sole();
        $this->assertNotNull($request->completed_at);
        $this->assertNull($request->token_hash);
        $this->assertSame($result->id, $request->result_id);
        $this->assertSame($result->id, $request->result()->id);
        foreach (['questionnaire_wrong_birth_date', 'questionnaire_opened', 'questionnaire_completed'] as $event) {
            $this->assertTrue(AccessLog::where('event', $event)->whereNull('user_id')->exists(), $event);
        }

        // The link works once.
        $this->get("/questionario/{$token}")->assertOk()->assertSee('Link non valido');

        // In the patient page, as filled in by the patient.
        $this->actingAs(User::role(User::PHYSIOTHERAPIST_ROLE)->first());
        $this->page()->assertSee(['Roland and Morris Disability Questionnaire (compilato dal paziente)', 'Compilata dal paziente', 'Parte del terapista', 'Totale:', 'clinicamente rilevante']);
    }

    #[Test]
    public function tooManyWrongBirthDatesOrAnExpiredLinkStopIt(): void
    {
        $token = $this->sendByEmail();
        auth()->logout();

        for ($i = 0; $i < QuestionnaireRequest::MAX_ATTEMPTS; $i++) {
            $this->post("/questionario/{$token}/verifica", ['birth_date' => '2000-01-01']);
        }
        $this->get("/questionario/{$token}")->assertOk()->assertSee('Link non valido');
        $this->post("/questionario/{$token}/verifica", ['birth_date' => '1980-01-15'])->assertRedirect("/questionario/{$token}");
        $this->get("/questionario/{$token}")->assertSee('Link non valido');

        $this->actingAs(User::role(User::PHYSIOTHERAPIST_ROLE)->first());
        $token = $this->sendByEmail();
        auth()->logout();
        $this->travel(QuestionnaireRequest::DAYS + 1)->days();
        $this->get("/questionario/{$token}")->assertOk()->assertSee('Link non valido');
        $this->get('/questionario/'.str_repeat('a', 64))->assertOk()->assertSee('Link non valido');
    }

    #[Test]
    public function everyAccessLogEventFitsItsColumn(): void
    {
        // access_logs.event is a string(32): MySQL refuses longer names (SQLite of the tests does not).
        foreach (array_keys(AccessLog::EVENT_LABELS) as $event) {
            $this->assertLessThanOrEqual(32, strlen($event), $event);
        }
    }

    #[Test]
    public function theProposedMessageIsSignedWithTheFirstNameOfThePhysiotherapist(): void
    {
        \App\Models\StudioSetting::create(['data' => ['entity_type' => 'individual', 'first_name' => 'Davide', 'last_name' => 'Casiraghi', 'name' => 'IlTuoFisio']]);
        \App\Support\Gestionale\Studio::flush();
        $patient = \App\Models\Patient::factory()->create(['first_name' => 'Linda']);

        foreach (['first', 'another', 'followup'] as $type) {
            $message = \App\Services\Gestionale\Questionnaires::defaultMessage($patient, \App\Scales\RolandMorris::class, $type);
            $this->assertStringEndsWith("Grazie e a presto,\nDavide", $message);
            $this->assertStringNotContainsString('IlTuoFisio', $message);
        }
        $this->assertSame('Questionario da compilare', \App\Services\Gestionale\Questionnaires::defaultSubject());
    }
}
