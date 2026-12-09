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

/** "Invia al paziente" of the Diario trattamenti: email with the PDF, or WhatsApp with the text. */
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
            'body' => '<p>Mobilizzazione <strong>lombare</strong></p><ul><li>Esercizio 1</li><li>Esercizio 2</li></ul>',
        ]);
    }

    private function page()
    {
        return Livewire::test(ViewPatient::class, ['record' => $this->patient->getRouteKey()])->set('tab', 'diario');
    }

    #[Test]
    public function theTreatmentIsSentByEmailWithThePdf(): void
    {
        $this->page()
            ->assertSee(['Invia al paziente', 'Con il PDF allegato, a mario@example.test'])
            ->call('sendNote', $this->note->id, 'email')
            ->assertReturned('')
            ->assertNotified('Trattamento inviato per email a mario@example.test');

        Mail::assertSent(TreatmentNoteMail::class, fn (TreatmentNoteMail $mail) => $mail->hasTo('mario@example.test')
            && $mail->hasSubject('Il tuo trattamento del 09/12/2026')
            && $mail->attachments()[0]->as === 'trattamento-2026-12-09.pdf');
        $this->assertStringStartsWith('%PDF', TreatmentNoteSender::pdf($this->note));
        $this->assertDatabaseHas('access_logs', ['event' => 'treatment_note_sent', 'subject_id' => $this->note->id]);
    }

    #[Test]
    public function onWhatsappTheChatOpensWithTheText(): void
    {
        $url = $this->page()->call('sendNote', $this->note->id, 'whatsapp')->effects['returns'][0];

        $this->assertStringStartsWith('https://wa.me/393331234567?text=', $url);
        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString("Ciao Mario,\n\nti invio il trattamento del 09/12/2026:\n\nMobilizzazione lombare\n• Esercizio 1\n• Esercizio 2", $text);
        Mail::assertNothingSent();
        $this->assertDatabaseHas('access_logs', ['event' => 'treatment_note_sent', 'subject_id' => $this->note->id]);
    }

    #[Test]
    public function withoutContactsItIsNotSent(): void
    {
        $this->patient->update(['email' => null, 'mobile' => null]);

        $this->page()
            ->assertSee(['Il paziente non ha un indirizzo email', 'Il paziente non ha un cellulare valido'])
            ->call('sendNote', $this->note->id, 'email')->assertReturned(null)->assertNotified('Il paziente non ha un indirizzo email')
            ->call('sendNote', $this->note->id, 'whatsapp')->assertReturned(null)->assertNotified('Il paziente non ha un cellulare valido');

        Mail::assertNothingSent();
        $this->assertDatabaseMissing('access_logs', ['event' => 'treatment_note_sent']);
    }
}
