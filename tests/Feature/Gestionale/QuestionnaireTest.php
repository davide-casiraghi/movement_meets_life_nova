<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\QuestionnaireMail;
use App\Models\AccessLog;
use App\Models\EvaluationTemplate;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\QuestionnaireRequest;
use App\Models\User;
use App\Services\Gestionale\Questionnaires;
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
        $this->page()->call('sendQuestionnaire', (string) EvaluationTemplate::standard($sheet)->id, 'email')->assertNotified('Questionario inviato per email');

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
        $this->assertSame([EvaluationTemplate::standard('roland_morris')->id, 'email'], [$request->evaluation_template_id, $request->channel]);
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
        $url = $this->page()->instance()->sendQuestionnaire((string) EvaluationTemplate::standard('roland_morris')->id, 'whatsapp');

        $this->assertStringStartsWith('https://wa.me/393331234567?text=', $url);
        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString('Ciao Mario', $text);
        $this->assertStringContainsString('/questionario/', $text);
        $this->assertStringNotContainsString('Roland', $text);
        $this->assertSame('whatsapp', QuestionnaireRequest::sole()->channel);
    }

    #[Test]
    public function itCannotBeSentWithoutBirthDateOrContacts(): void
    {
        $this->patient->update(['birth_date' => null]);
        $this->page()->call('sendQuestionnaire', (string) EvaluationTemplate::standard('roland_morris')->id, 'email')
            ->assertNotified('Inserisci la data di nascita del paziente: serve per aprire il questionario');

        $this->patient->update(['birth_date' => '1980-01-15', 'email' => null, 'mobile' => null]);
        $this->page()->call('sendQuestionnaire', (string) EvaluationTemplate::standard('roland_morris')->id, 'email')->assertNotified('Il paziente non ha un indirizzo email');
        $this->page()->call('sendQuestionnaire', (string) EvaluationTemplate::standard('roland_morris')->id, 'whatsapp')->assertNotified('Il paziente non ha un cellulare valido');
        // A sheet that is not "Compilabile dal paziente".
        $this->page()->call('sendQuestionnaire', (string) EvaluationTemplate::standard('aifi')->id, 'whatsapp')->assertNotified('Scheda non trovata');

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
        $this->post("/questionario/{$token}", ['answers' => ['si']])->assertRedirect("/questionario/{$token}");

        $this->post("/questionario/{$token}/verifica", ['birth_date' => '1980-01-15'])->assertRedirect("/questionario/{$token}");
        $this->get("/questionario/{$token}")->assertOk()
            ->assertSee(['Roland and Morris Disability Questionnaire', 'Sto a casa la maggior parte del tempo'])
            ->assertDontSee(['Rossi', 'Lattice']);

        $count = count(Questionnaires::fields(EvaluationTemplate::standard('roland_morris')->content));
        $this->assertSame(24, $count);

        // All the answers are required, and must be among the options.
        $this->post("/questionario/{$token}", ['answers' => array_fill(0, $count - 1, 'si')])->assertSessionHasErrors('answers');
        $this->post("/questionario/{$token}", ['answers' => array_fill(0, $count, 'forse')])->assertSessionHasErrors('answers');
        $this->assertSame(0, PatientEvaluation::count());

        $answers = array_merge(array_fill(0, 5, 'si'), array_fill(0, $count - 5, 'no'));
        $this->post("/questionario/{$token}", ['answers' => $answers])->assertOk()->assertSee('Grazie, Mario!');

        $evaluation = PatientEvaluation::sole();
        $this->assertSame('Roland and Morris Disability Questionnaire (compilato dal paziente)', $evaluation->title);
        $this->assertSame($this->patient->id, $evaluation->patient_id);
        $this->assertSame($count, substr_count($evaluation->content, 'gest-yn-default'));
        $this->assertSame(5, substr_count($evaluation->content, 'data-default="si"'));
        $this->assertStringContainsString('<span class="gest-total-value">5</span>', $evaluation->content);
        // Encrypted in the database.
        $this->assertStringNotContainsString('gest-yn-default', \Illuminate\Support\Facades\DB::table('patient_evaluations')->value('content'));

        $request = QuestionnaireRequest::sole();
        $this->assertNotNull($request->completed_at);
        $this->assertNull($request->token_hash);
        $this->assertSame($evaluation->id, $request->patient_evaluation_id);
        foreach (['questionnaire_wrong_birth_date', 'questionnaire_opened', 'questionnaire_completed'] as $event) {
            $this->assertTrue(AccessLog::where('event', $event)->whereNull('user_id')->exists(), $event);
        }

        // The link works once.
        $this->get("/questionario/{$token}")->assertOk()->assertSee('Link non valido');

        // In the patient page, as filled in by the patient.
        $this->actingAs(User::role(User::PHYSIOTHERAPIST_ROLE)->first());
        $this->page()->assertSee(['Roland and Morris Disability Questionnaire (compilato dal paziente)', 'Compilata dal paziente']);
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
    public function fillChecksTheAnswersAndComputesTheTotals(): void
    {
        $html = EvaluationTemplate::standard('barthel')->content;
        $fields = Questionnaires::fields($html);
        $this->assertSame('choice', $fields[0]['kind']);

        $answers = array_map(fn (array $field) => end($field['options']), $fields);
        $filled = Questionnaires::fill($html, $answers);
        $sum = array_sum(array_map('floatval', $answers));
        $this->assertStringContainsString('<span class="gest-total-value">'.$sum.'</span>', $filled);
        $this->assertSame(count($fields), substr_count($filled, 'gest-mc-default'));

        $this->expectException(\InvalidArgumentException::class);
        Questionnaires::fill($html, ['999']);
    }
}
