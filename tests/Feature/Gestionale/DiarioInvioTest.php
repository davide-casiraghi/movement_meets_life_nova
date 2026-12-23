<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\TreatmentNoteMail;
use App\Models\Patient;
use App\Models\TreatmentNote;
use App\Models\User;
use App\Services\Gestionale\TreatmentNoteSender;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** "Invia al paziente" of the Diario trattamenti: the text, changed before sending, by email or WhatsApp. */
class DiarioInvioTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    private TreatmentNote $note;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
        Mail::fake();

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);

        $this->patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'email' => 'mario@example.test', 'mobile' => '+39 333 1234567']);
        $this->note = TreatmentNote::create([
            'patient_id' => $this->patient->id, 'number' => 1, 'treated_on' => '2026-12-09', 'created_by' => $user->id,
            'body' => '<p>Mobilizzazione <strong>lombare</strong></p>',
            'reasoning_hypothesis' => '<p>Lombalgia</p>',
            'home_exercises' => '<ul><li>Esercizio 1</li><li>Esercizio 2</li></ul>',
        ]);
    }

    private function page()
    {
        return Livewire::test(ViewPatient::class, ['record' => $this->patient->getRouteKey()])->set('tab', 'diario');
    }

    #[Test]
    public function theMessageIsProposedAndSentByEmailAsChanged(): void
    {
        $page = $this->page()->assertSee(['Invia esercizi al paziente', 'Invia gli esercizi per casa del trattamento n° ', 'A mario@example.test']);

        $proposed = $page->call('noteMessage', $this->note->id)->effects['returns'][0];
        $this->assertSame('I tuoi esercizi per casa del 09/12/2026', $proposed['subject']);
        $this->assertStringStartsWith("Ciao Mario,\n\necco gli esercizi da fare a casa dopo il trattamento del 09/12/2026:\n\n• Esercizio 1\n• Esercizio 2\n\nA presto", $proposed['message']);
        // Only the exercises: not the treatment nor the clinical reasoning.
        $this->assertStringNotContainsString('Mobilizzazione', $proposed['message']);
        $this->assertStringNotContainsString('Lombalgia', $proposed['message']);

        $page->call('sendNote', $this->note->id, 'email', '   ', 'Oggetto')->assertReturned(null)->assertNotified('Scrivi il messaggio')
            ->call('sendNote', $this->note->id, 'email', 'Ciao', ' ')->assertReturned(null)->assertNotified('Scrivi l’oggetto dell’email');
        Mail::assertNothingSent();

        $page->call('sendNote', $this->note->id, 'email', "Ciao Mario,\n\nesercizi cambiati da me.", 'Il trattamento di oggi')
            ->assertReturned('')
            ->assertNotified('Esercizi inviati per email a mario@example.test');

        Mail::assertSent(TreatmentNoteMail::class, fn (TreatmentNoteMail $mail) => $mail->hasTo('mario@example.test')
            && $mail->hasSubject('Il trattamento di oggi')
            && str_contains($mail->render(), 'esercizi cambiati da me.'));
        $this->assertDatabaseHas('access_logs', ['event' => 'treatment_note_sent', 'subject_id' => $this->note->id]);
    }

    #[Test]
    public function onWhatsappTheChatOpensWithTheMessage(): void
    {
        $url = $this->page()->call('sendNote', $this->note->id, 'whatsapp', "Ciao Mario,\nesercizi di oggi")->effects['returns'][0];

        $this->assertSame('https://wa.me/393331234567?text='.rawurlencode("Ciao Mario,\nesercizi di oggi"), $url);
        Mail::assertNothingSent();
        $this->assertDatabaseHas('access_logs', ['event' => 'treatment_note_sent', 'subject_id' => $this->note->id]);

        $this->page()->call('sendNote', $this->note->id, 'whatsapp', str_repeat('a', TreatmentNoteSender::WHATSAPP_MAX + 1))
            ->assertReturned(null)->assertNotified('Il messaggio è troppo lungo per WhatsApp (al massimo '.TreatmentNoteSender::WHATSAPP_MAX.' caratteri): accorcialo o invialo per email');
    }

    #[Test]
    public function withoutExercisesForHomeItIsNotSent(): void
    {
        $this->note->update(['home_exercises' => null]);

        $this->page()
            ->assertSeeHtml('title="Scrivi prima gli esercizi per casa del trattamento"')
            ->call('sendNote', $this->note->id, 'email', 'Ciao', 'Oggetto')->assertReturned(null)->assertNotified('Questo trattamento non ha esercizi per casa');
        Mail::assertNothingSent();
    }

    #[Test]
    public function withoutContactsItIsNotSent(): void
    {
        $this->patient->update(['email' => null, 'mobile' => null]);

        $this->page()
            ->assertSee(['Il paziente non ha un indirizzo email', 'Il paziente non ha un cellulare valido'])
            ->call('sendNote', $this->note->id, 'email', 'Ciao', 'Oggetto')->assertReturned(null)->assertNotified('Il paziente non ha un indirizzo email')
            ->call('sendNote', $this->note->id, 'whatsapp', 'Ciao')->assertReturned(null)->assertNotified('Il paziente non ha un cellulare valido');

        Mail::assertNothingSent();
        $this->assertDatabaseMissing('access_logs', ['event' => 'treatment_note_sent']);
    }
}
