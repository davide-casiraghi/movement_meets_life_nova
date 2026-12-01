<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\SchedeDiValutazione;
use App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor;
use App\Models\EvaluationTemplate;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SchedeDiValutazioneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user);
    }

    #[Test]
    public function mySheetsAndTheStandardLibraryAreListed(): void
    {
        $default = EvaluationTemplate::where('is_default', true)->firstOrFail();

        Livewire::test(SchedeDiValutazione::class)
            ->assertSee(['Schede di valutazione', 'Le tue schede e la libreria Standard', 'Nuova scheda', 'Le mie schede', 'Libreria Standard', 'Default', 'Valutazione di Spalla', 'Valutazione post amputazione'])
            ->assertCountTableRecords(8)
            ->searchTable('spalla')
            ->assertSee('Valutazione di Spalla')
            ->assertDontSee('Valutazione Anca')
            ->searchTable('')
            ->callTableAction('duplicate', $default)
            ->assertNotified('«Esame dei bisogni del paziente (copia)» aggiunta alle tue schede')
            ->set('tab', 'library')
            ->assertSee(['Roland and Morris Disability Questionnaire', 'Scheda AIFI', 'Trunk Impairment Scale (TIS)', 'Indice di Barthel', 'Motricity Index', 'Achilles tendon score', 'The Upper Extremity Functional Index'])
            ->mountTableAction('preview', 'barthel')
            ->assertMountedActionModalSee(['Indice di Barthel', 'Lorem ipsum dolor sit amet'])
            ->unmountTableAction()
            ->callTableAction('duplicate', 'barthel')
            ->assertSet('tab', 'mine');

        $this->assertSame(10, EvaluationTemplate::count());
        $this->assertStringContainsString('Lorem ipsum', EvaluationTemplate::where('name', 'Indice di Barthel')->firstOrFail()->content);

        Livewire::test(SchedeDiValutazione::class)
            ->callTableAction('delete', EvaluationTemplate::where('name', 'Indice di Barthel')->firstOrFail());
        $this->assertSame(9, EvaluationTemplate::count());
    }

    #[Test]
    public function aNewSheetIsSavedWithItsNameChecked(): void
    {

        $this->assertSame('Nuova scheda', Livewire::test(EvaluationTemplateEditor::class)->instance()->getTitle());

        Livewire::test(EvaluationTemplateEditor::class)
            ->assertSee(['Torna alle schede di valutazione', 'Es. Scala di Oswestry', 'Salva'])
            ->assertDontSee('Inserisci placeholder')
            ->set('name', 'X')
            ->call('save', '<p>Ciao</p>')
            ->assertHasErrors(['name' => 'between'])
            ->assertSee('Il nome deve avere tra 2 e 150 caratteri')
            ->set('name', 'Scala di Oswestry')
            ->call('save', '<p>Ciao</p><script>alert(1)</script>')
            ->assertHasNoErrors();

        $sheet = EvaluationTemplate::where('name', 'Scala di Oswestry')->firstOrFail();
        $this->assertStringNotContainsString('script', $sheet->content);

        Livewire::test(EvaluationTemplateEditor::class, ['record' => $sheet->id])
            ->assertSet('name', 'Scala di Oswestry')
            ->assertSee('Scala di Oswestry');
    }

    #[Test]
    public function theSheetEditorHasYesNoQuestionsWithTheirDefaultAnswer(): void
    {
        Livewire::test(EvaluationTemplateEditor::class)
            ->assertSee(['Scrivi la domanda…', 'Inserisci'])->assertSeeHtml(['>SI/NO</button>', '>NPRS</button>'])->assertSee(['Scelta Multipla', '0-4 (Mai → Sempre)', '0-5 (Mai → Quasi sempre → Sempre)', 'Frequenza (0-4)', 'Più volte al giorno', 'Intensità (0-4)', 'Molto forte', 'Personalizzata…', 'Inserisci Domanda a Scelta Multipla Personalizzata', 'Compila il Valore solo per dare un punteggio numerico', 'Aggiungi risposta', 'Inserisci Domanda']);

        // The Modulistica editor has no evaluation fields.
        Livewire::test(\App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor::class)
            ->assertDontSeeHtml(['>SI/NO</button>', '>NPRS</button>'])->assertDontSee('0-4 (Mai → Sempre)');

        $field = '<div class="gest-yn fi-btn" data-field="yesno" data-default="no" onclick="alert(1)">'
            .'<p class="gest-yn-question">Il dolore peggiora di notte?</p>'
            .'<div class="gest-yn-answers" contenteditable="false"><span class="gest-yn-answer" data-value="si">Sì</span>'
            .'<span class="gest-yn-answer gest-yn-default" data-value="no">No</span></div></div>'
            .'<div class="gest-nprs" data-field="nprs" data-default="7"><p class="gest-nprs-label">Scala NPRS (Numeric Pain Rating Scale):</p>'
            .'<div class="gest-nprs-values"><span class="gest-nprs-value" data-value="6">6</span><span class="gest-nprs-value gest-nprs-default" data-value="7">7</span></div></div>'
            .'<div class="gest-mc" data-field="choice" data-default="2"><p class="gest-mc-question">Quanto spesso ha dolore?</p>'
            .'<div class="gest-mc-options"><span class="gest-mc-option" data-value="1">Raramente<span class="gest-mc-score">1</span></span>'
            .'<span class="gest-mc-option gest-mc-default" data-value="2">Qualche volta<span class="gest-mc-score">2</span></span></div></div>';

        Livewire::test(EvaluationTemplateEditor::class)
            ->set('name', 'Dolore notturno')
            ->call('save', $field)
            ->assertHasNoErrors();

        $content = EvaluationTemplate::where('name', 'Dolore notturno')->firstOrFail()->content;
        $this->assertStringContainsString('<div class="gest-yn" data-field="yesno" data-default="no">', $content);
        $this->assertStringContainsString('<span class="gest-yn-answer gest-yn-default" data-value="no">No</span>', $content);
        $this->assertStringContainsString('Il dolore peggiora di notte?', $content);
        $this->assertStringContainsString('<div class="gest-nprs" data-field="nprs" data-default="7">', $content);
        $this->assertStringContainsString('<span class="gest-nprs-value gest-nprs-default" data-value="7">7</span>', $content);
        $this->assertStringContainsString('<div class="gest-mc" data-field="choice" data-default="2">', $content);
        $this->assertStringContainsString('<span class="gest-mc-option gest-mc-default" data-value="2">Qualche volta<span class="gest-mc-score">2</span></span>', $content);
        $this->assertStringNotContainsString('fi-btn', $content);
        $this->assertStringNotContainsString('onclick', $content);
    }
}
