<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\SchedeDiValutazione;
use App\Filament\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor;
use App\Models\EvaluationTemplate;
use App\Scales\AchillesTendon;
use App\Scales\RolandMorris;
use App\Scales\Scales;
use App\Models\StudioSetting;
use App\Support\Gestionale\Studio;
use App\Support\TemplateHtml;
use App\Models\User;
use Filament\Facades\Filament;
use App\Http\Controllers\Gestionale\TemplateImageController;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Support\Facades\Storage;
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
    public function libraryFlagCompilabileDalPazienteIsSavedAndUsedByTheQuestionnaire(): void
    {
        // Defaults: the questionnaires the patient fills in.
        $this->assertSame(['roland_morris', 'achilles'], Scales::patientFillable());

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->assertSee('Compilabile dal paziente')
            ->call('updateTableColumnState', 'patient_fillable', 'achilles', false);

        $this->assertSame(['roland_morris'], Scales::patientFillable());
        $this->assertSame(['roland_morris'], StudioSetting::query()->first()->data['patient_fillable_scales']);

        // "Invia questionario" of the patient page lists only those.
        $patient = \App\Models\Patient::factory()->create();
        $page = Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(\App\Filament\Resources\Patients\Pages\ViewPatient::class, ['record' => $patient->getRouteKey()]);
        $this->assertSame(['roland_morris'], collect($page->instance()->questionnaireSheets())->pluck('key')->all());
        $page->call('sendQuestionnaire', 'achilles', 'email')->assertNotified('Scheda non trovata');
    }

    #[Test]
    public function theScalesAreWrittenInCodeAndOnlyPreviewed(): void
    {
        $page = Livewire::test(SchedeDiValutazione::class)->set('tab', 'library');

        // No editor for the scales: only "Anteprima".
        $page->assertCountTableRecords(2)
            ->assertTableActionExists('preview', record: 'roland_morris')
            ->assertTableActionDoesNotExist('edit', record: 'roland_morris')
            ->assertTableActionDoesNotExist('duplicate', record: 'roland_morris')
            ->assertTableActionDoesNotExist('delete', record: 'roland_morris');

        // "Nuova scheda" always adds to "Le mie schede".
        $page->assertActionHasUrl('newSheet', EvaluationTemplateResource::getUrl('create'));
        $this->assertSame('Nuova scheda', Livewire::withQueryParams(['libreria' => '1'])->test(EvaluationTemplateEditor::class)->instance()->getTitle());
        $this->assertSame(8, EvaluationTemplate::count());
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('evaluation_templates', 'library'));

        // One table per scale, a column per answer.
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumns('scale_roland_morris', ['patient_id', 'q1', 'q24', 'notes', 'filled_by']));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumns('scale_achilles_tendon', ['patient_id', 'q1', 'q7', 'notes', 'filled_by']));
    }

    #[Test]
    public function mySheetsAndTheStandardLibraryAreListed(): void
    {
        $default = EvaluationTemplate::where('is_default', true)->firstOrFail();

        Livewire::test(SchedeDiValutazione::class)
            ->assertSee(['Schede di valutazione', 'Le tue schede e le scale di valutazione', 'Nuova scheda', 'Le mie schede', 'Scale di valutazione', 'Default', 'Valutazione di Spalla', 'Valutazione post amputazione'])
            ->assertCountTableRecords(8)
            ->searchTable('spalla')
            ->assertSee('Valutazione di Spalla')
            ->assertDontSee('Valutazione Anca')
            ->searchTable('')
            ->callTableAction('duplicate', $default)
            ->assertNotified('«Esame dei bisogni del paziente (copia)» aggiunta alle tue schede')
            ->set('tab', 'library')
            ->assertSee(['Roland and Morris Disability Questionnaire', 'Valutazione Tendinopatia Achillea (VISA-A-I)'])
            ->mountTableAction('preview', 'achilles')
            ->assertMountedActionModalSee(['Scala di valutazione', 'Valutazione Tendinopatia Achillea (VISA-A-I)', 'Ultima modifica 3 dic 2026', '6. Quanti saltelli a una gamba può fare senza aver dolore?', 'Parte del terapista', 'Totale:', '/ 70', 'Osservazioni:']);
        $this->assertSame(9, EvaluationTemplate::count());

        Livewire::test(SchedeDiValutazione::class)
            ->callTableAction('delete', EvaluationTemplate::where('name', 'Esame dei bisogni del paziente (copia)')->firstOrFail());
        $this->assertSame(8, EvaluationTemplate::count());
    }

    #[Test]
    public function aNewSheetIsSavedWithItsNameChecked(): void
    {

        $this->assertSame('Nuova scheda', Livewire::test(EvaluationTemplateEditor::class)->instance()->getTitle());

        // "Copia formattazione", next to the text colour (in both editors).
        Livewire::test(EvaluationTemplateEditor::class)->assertSeeHtml('title="Copia la formattazione da un punto e applicala a un altro"');
        Livewire::test(\App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor::class)->assertSeeHtml('title="Copia la formattazione da un punto e applicala a un altro"');

        // "Linea orizzontale" only in the evaluation sheets; the <hr> survives saving.
        Livewire::test(EvaluationTemplateEditor::class)->assertSeeHtml('title="Linea orizzontale"');

        // The time of the last save is shown next to "Salva".
        \Illuminate\Support\Carbon::setTestNow('2026-12-01 13:11:00');
        $sheet = EvaluationTemplate::create(['name' => 'Scheda prova', 'content' => '<p>x</p>']);
        Livewire::test(EvaluationTemplateEditor::class, ['record' => $sheet->id])->assertSee('Salvata alle 14:11');
        \Illuminate\Support\Carbon::setTestNow('2026-12-03 09:00:00');
        Livewire::test(EvaluationTemplateEditor::class, ['record' => $sheet->id])
            ->assertSee('Salvata il 01/12/2026 alle 14:11')
            ->call('save', '<p>y</p>')
            ->assertSee('Salvata alle 10:00');
        \Illuminate\Support\Carbon::setTestNow();
        Livewire::test(EvaluationTemplateEditor::class)->assertSeeHtml(['title="Grassetto"', 'title="Corsivo"', 'title="Sottolineato"', 'formats.underline']);
        Livewire::test(\App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor::class)->assertDontSeeHtml('title="Linea orizzontale"');
        $this->assertSame('<p>a</p><hr /><p>b</p>', \App\Support\TemplateHtml::sanitize('<p>a</p><hr><p>b</p>', true));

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

    #[Test]
    public function imagesAreUploadedAndKeptSafely(): void
    {
        Storage::fake('local');

        Livewire::test(EvaluationTemplateEditor::class)
            ->assertSeeHtml('title="Inserisci/modifica immagine"')
            ->assertSee(['Inserisci/modifica immagine', 'Generale', 'Carica', 'Sorgente', 'Descrizione alternativa', 'Larghezza', 'Altezza', 'Trascina qui un', 'Scegli un'])
            ->set('imageUpload', UploadedFile::fake()->image('schema.png', 400, 300))
            ->call('storeImage')
            ->assertHasNoErrors();

        $files = Storage::disk('local')->files('template-images');
        $this->assertCount(1, $files);
        $name = basename($files[0]);
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}\.png$/', $name);

        // Served behind the login (panel route) to who can use the sheets.
        $route = route('filament.gestionale.template-images.show', ['image' => $name], absolute: false);
        $this->assertSame("/gestionale/editor/immagini/{$name}", $route);
        $request = Request::create($route);
        $request->setUserResolver(fn () => auth()->user());
        $this->assertSame(200, app(TemplateImageController::class)($request, $name)->getStatusCode());

        $stranger = User::factory()->create();
        $request->setUserResolver(fn () => $stranger);
        try {
            app(TemplateImageController::class)($request, $name);
            $this->fail('A user without access got the image.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
        $this->assertFalse(\Illuminate\Support\Facades\Route::getRoutes()->getByName('filament.gestionale.template-images.show')->matches(Request::create('/gestionale/editor/immagini/..%2F.env')));

        // No SVG (it could carry scripts) and nothing that is not an image.
        Livewire::test(EvaluationTemplateEditor::class)
            ->set('imageUpload', UploadedFile::fake()->create('disegno.svg', 10, 'image/svg+xml'))
            ->call('storeImage')
            ->assertHasErrors(['imageUpload' => 'mimes']);
        $this->assertCount(1, Storage::disk('local')->files('template-images'));

        // The Modulistica editor has no image button.
        Livewire::test(\App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor::class)
            ->assertDontSeeHtml('title="Inserisci/modifica immagine"');

        Livewire::test(EvaluationTemplateEditor::class)
            ->set('name', 'Con immagini')
            ->call('save', '<p><img src="/gestionale/editor/immagini/'.$name.'" alt="Schema" width="400" height="300"></p>'
                .'<p><img src="https://example.org/a.png" alt="Fuori" width="abc" height="50" onerror="alert(1)"></p>'
                .'<p><img src="data:image/png;base64,AAAA" alt="Dati"><img src="javascript:alert(1)" alt="Script"><img src="/logout" alt="Altro"></p>');

        $content = EvaluationTemplate::where('name', 'Con immagini')->firstOrFail()->content;
        $this->assertStringContainsString('<img src="/gestionale/editor/immagini/'.$name.'" alt="Schema" width="400" height="300" />', $content);
        $this->assertStringContainsString('src="https://example.org/a.png"', $content);
        $this->assertStringNotContainsString('width="abc"', $content);
        $this->assertStringNotContainsString('onerror', $content);
        $this->assertStringNotContainsString('data:image', $content);
        $this->assertStringNotContainsString('javascript', $content);
        $this->assertStringNotContainsString('/logout', $content);
    }

    #[Test]
    public function theSheetsWrittenInTheEditorAreLoadedByTheMigrations(): void
    {
        $this->assertSame(8, EvaluationTemplate::count());
        $this->assertStringContainsString('Segno di POPEY', EvaluationTemplate::where('name', 'Valutazione di Spalla')->value('content'));
        $this->assertStringContainsString('Tinel', EvaluationTemplate::where('name', 'Valutazione tunnel carpale')->value('content'));
        $this->assertStringContainsString('ESAME SOGGETTIVO', EvaluationTemplate::where('name', 'Valutazione post amputazione')->value('content'));
        $this->assertSame(7, EvaluationTemplate::where('content', 'not like', '%Lorem ipsum%')->count());

        $needs = EvaluationTemplate::where('name', 'Esame dei bisogni del paziente')->value('content');
        $this->assertStringContainsString('SCHEDA DI VALUTAZIONE FISIOTERAPICA', $needs);
        $this->assertStringContainsString('<strong>Red flags:', $needs);
        $this->assertStringContainsString('FLAGS', $needs);
        $this->assertSame(13, substr_count($needs, 'data-field="yesno"'));
        $this->assertSame(4, substr_count($needs, '<hr'));
        $this->assertSame($needs, \App\Support\TemplateHtml::sanitize($needs, true));

        // Still to be written.
        $this->assertStringContainsString('Lorem ipsum', EvaluationTemplate::where('name', 'Trattamento effettuato')->value('content'));
    }

    #[Test]
    public function theRolandMorrisScaleIsPreviewedWithThePartOfThePhysiotherapist(): void
    {
        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'roland_morris')
            ->assertMountedActionModalSee([
                'Roland and Morris Disability Questionnaire', 'Ultima modifica 3 dic 2026',
                '1. Sto a casa la maggior parte del tempo a causa della mia schiena.',
                '24. Sto nel letto la maggior parte del tempo a causa della mia schiena.',
                'Parte del terapista', 'Non visibile al paziente', 'Totale:', '/ 24', 'Osservazioni:',
                'Interpretazione del risultato', 'Almeno 14 risposte SI:',
            ]);

        // Every SI counts 1; the interpretation follows the total.
        $this->assertSame(24, count(RolandMorris::questions()));
        $answers = array_fill_keys(RolandMorris::questionKeys(), 'no');
        $this->assertSame([0, 'Da 0 a 9 risposte SI'], [RolandMorris::score($answers), RolandMorris::interpretation(0)['label']]);
        foreach (range(1, 12) as $n) {
            $answers['q'.$n] = 'si';
        }
        $this->assertSame(12, RolandMorris::score($answers));
        $this->assertStringStartsWith('Lombalgia sub-acuta o cronica a media disabilità', RolandMorris::interpretation(12)['text']);
        $this->assertSame('Almeno 14 risposte SI', RolandMorris::interpretation(14)['label']);
        $this->assertTrue(RolandMorris::isValidAnswer('q1', 'si'));
        $this->assertFalse(RolandMorris::isValidAnswer('q1', 'forse'));
        $this->assertFalse(RolandMorris::isValidAnswer('q25', 'si'));
    }

    #[Test]
    public function theAchillesTendonScoreAddsUpItsAnswers(): void
    {
        $questions = AchillesTendon::questions();
        $this->assertSame(['scale', 'scale', 'scale', 'scale', 'scale', 'scale', 'choice'], array_column($questions, 'type'));
        $this->assertSame("10 = 100 minuti\n0 = 0 minuti", $questions[0]['hint']);
        $this->assertSame(['0', '4', '7', '10'], array_map('strval', array_keys($questions[6]['options'])));
        $this->assertSame(70, AchillesTendon::maxScore());
        $this->assertSame(3 + 10 + 7, AchillesTendon::score(['q1' => '3', 'q2' => '10', 'q7' => '7']));
        $this->assertFalse(AchillesTendon::isValidAnswer('q7', '5'));
        $this->assertNull(AchillesTendon::interpretation(20));
    }

    #[Test]
    public function sectionsKeepTheirElementsAndTheirTotal(): void
    {
        Livewire::test(EvaluationTemplateEditor::class)->assertSeeHtml('x-on:click="insertSection()">Sezione</button>');
        Livewire::test(\App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor::class)->assertDontSeeHtml('>Sezione</button>');

        $html = '<div class="gest-section" data-field="section"><div class="gest-section-body">'
            .'<div class="gest-yn" data-field="yesno" data-default="si"><p class="gest-yn-question">Dolore?</p></div>'
            .'</div><div class="gest-total" data-field="total"><span class="gest-total-label">Totale:</span><span class="gest-total-value">1</span></div></div>';
        $sheet = EvaluationTemplate::create(['name' => 'Con sezione', 'content' => $html.'<div class="gest-section-evil" onclick="x()">x</div>']);

        $this->assertStringContainsString($html, $sheet->content);
        $this->assertStringNotContainsString('onclick', $sheet->content);

    }
}
