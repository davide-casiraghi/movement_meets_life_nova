<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\SchedeDiValutazione;
use App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor;
use App\Models\EvaluationTemplate;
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
        $this->assertSame(['roland_morris', 'achilles'], Studio::patientFillableSheets());

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->assertSee('Compilabile dal paziente')
            ->call('updateTableColumnState', 'patient_fillable', 'barthel', true)
            ->call('updateTableColumnState', 'patient_fillable', 'achilles', false);

        $this->assertSame(['roland_morris', 'barthel'], Studio::patientFillableSheets());
        $this->assertSame(['roland_morris', 'barthel'], StudioSetting::query()->first()->data['patient_fillable_sheets']);

        // "Invia questionario" of the patient page lists only those.
        $patient = \App\Models\Patient::factory()->create();
        $page = Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(\App\Filament\Resources\Patients\Pages\ViewPatient::class, ['record' => $patient->getRouteKey()]);
        $this->assertSame(['barthel', 'roland_morris'], collect($page->instance()->questionnaireSheets())->pluck('key')->sort()->values()->all());
        $page->call('sendQuestionnaire', 'achilles', 'email')->assertNotified('Scheda non trovata');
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
            ->mountTableAction('preview', 'tis')
            ->assertMountedActionModalSee(['Scheda valutazione', 'Libreria Standard', 'Trunk Impairment Scale (TIS)', 'Usa come default', 'Duplica', 'Ultima modifica 12 nov 2026', 'Lorem ipsum dolor sit amet'])
            ->unmountTableAction()
            ->callTableAction('duplicate', 'tis')
            ->assertSet('tab', 'mine');
        $this->assertSame(10, EvaluationTemplate::count());
        $this->assertStringContainsString('Lorem ipsum', EvaluationTemplate::where('name', 'Trunk Impairment Scale (TIS)')->firstOrFail()->content);

        Livewire::test(SchedeDiValutazione::class)
            ->callTableAction('delete', EvaluationTemplate::where('name', 'Trunk Impairment Scale (TIS)')->firstOrFail());
        $this->assertSame(9, EvaluationTemplate::count());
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
    public function theRolandMorrisSheetIsShownAndCanBecomeTheDefault(): void
    {
        $page = Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'roland_morris')
            ->assertMountedActionModalSee([
                'Roland and Morris Disability Questionnaire', 'Ultima modifica 16 nov 2026',
                '1. Sto a casa la maggior parte del tempo a causa della mia schiena.',
                '24. Sto nel letto la maggior parte del tempo a causa della mia schiena.',
                'Totale:', 'Osservazioni:', 'INTERPRETAZIONE DEL RISULTATO', 'Almeno 14 risposte SI:',
            ]);
        $this->assertSame(24, substr_count(SchedeDiValutazione::libraryContent('roland_morris'), 'data-field="yesno"'));

        $page->call('useLibraryAsDefault', 'roland_morris')
            ->assertNotified('«Roland and Morris Disability Questionnaire» è ora la scheda di default')
            ->assertSet('tab', 'mine');

        $default = EvaluationTemplate::where('is_default', true)->sole();
        $this->assertSame('Roland and Morris Disability Questionnaire', $default->name);
        $this->assertStringContainsString('<div class="gest-total" data-field="total">', $default->content);

        // Once more: no second copy.
        Livewire::test(SchedeDiValutazione::class)->call('useLibraryAsDefault', 'roland_morris');
        $this->assertSame(1, EvaluationTemplate::where('name', 'Roland and Morris Disability Questionnaire')->count());

        Livewire::test(SchedeDiValutazione::class)->call('duplicateLibrary', 'roland_morris');
        $this->assertSame(2, EvaluationTemplate::where('name', 'Roland and Morris Disability Questionnaire')->count());
        $this->assertSame(1, EvaluationTemplate::where('is_default', true)->count());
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

        // The Roland and Morris questions sit in a section, so its Totale adds up the SI.
        $this->assertMatchesRegularExpression('#<div class="gest-section" data-field="section"><div class="gest-section-body">\s*<div class="gest-yn"#', SchedeDiValutazione::libraryContent('roland_morris'));
    }

    #[Test]
    public function theAifiSheetIsShownInTheLibrary(): void
    {
        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'aifi')
            ->assertMountedActionModalSee(['Scheda AIFI', 'Ultima modifica 16 nov 2026', 'Diagnosi fisioterapica', 'Valutazione di fine trattamento'])
            ->assertMountedActionModalSeeHtml(['<h2>Motivi per i quali il paziente richiede l&#039;intervento del fisioterapista</h2>', '<span style="font-size: 13px">(ipotesi dei rapporti di causalità']);

        $this->assertSame(7, substr_count(SchedeDiValutazione::libraryContent('aifi'), '<h2>'));
    }

    #[Test]
    public function theAchillesTendonScoreIsShownInTheLibrary(): void
    {
        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'achilles')
            ->assertMountedActionModalSeeHtml(['10 &#61; 100 minuti'])
            ->assertMountedActionModalSee(['Achilles tendon score', 'Ultima modifica 12 nov 2026', '6. Quanti saltelli a una gamba può fare senza aver dolore?', '7. Svolge regolarmente sport o attività fisica?', 'Totale:', 'Osservazioni:']);

        $html = TemplateHtml::sanitize(SchedeDiValutazione::libraryContent('achilles'), images: true);
        $this->assertSame(6, substr_count($html, 'data-field="nprs"'));
        $this->assertSame(1, substr_count($html, 'data-field="choice"'));
        $this->assertStringContainsString('<span class="gest-mc-option" data-value="10">Gare allo stesso livello', $html);
        $this->assertMatchesRegularExpression('#<div class="gest-section" data-field="section"><div class="gest-section-body">\s*<div class="gest-nprs"#', $html);
    }

    #[Test]
    public function theBarthelIndexAddsUpToOneHundred(): void
    {
        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'barthel')
            ->assertMountedActionModalSee(['Indice di Barthel', 'Ultima modifica 12 nov 2026', 'Indice di Barthel ADL', 'ALIMENTAZIONE', 'SCALE', 'In grado di salire e scendere le scale autonomamente', 'Totale:', 'Osservazioni:']);

        $html = TemplateHtml::sanitize(SchedeDiValutazione::libraryContent('barthel'), images: true);
        $this->assertSame(10, substr_count($html, 'data-field="choice"'));

        // The best answer of every item: 100 in all.
        preg_match_all('#<div class="gest-mc-options">(.*?)</div>#s', $html, $options);
        $best = array_sum(array_map(fn (string $item) => max(array_map('intval', preg_match_all('/data-value="(\d+)"/', $item, $m) ? $m[1] : [0])), $options[1]));
        $this->assertSame(100, $best);
    }
}
