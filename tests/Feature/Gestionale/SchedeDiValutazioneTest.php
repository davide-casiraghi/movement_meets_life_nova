<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\SchedeDiValutazione;
use App\Filament\Resources\EvaluationTemplates\EvaluationTemplateResource;
use App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor;
use App\Models\EvaluationTemplate;
use App\Scales\AchillesRupture;
use App\Scales\AchillesTendon;
use App\Scales\TrunkControl;
use App\Scales\Tinetti;
use App\Scales\StartBack;
use App\Scales\Cait;
use App\Scales\Ashworth;
use App\Scales\Barthel;
use App\Scales\FuglMeyer;
use App\Scales\Hoos;
use App\Scales\TimedUpAndGo;
use App\Scales\Updrs;
use App\Scales\Lefs;
use App\Scales\Phat;
use App\Scales\Fash;
use App\Scales\CentralSensitization;
use App\Scales\Fabq;
use App\Scales\RotatorCuff;
use App\Scales\Kjoc;
use App\Scales\Prtee;
use App\Scales\BostonCarpalTunnel;
use App\Scales\Prwhe;
use App\Scales\GlutealTendon;
use App\Scales\Hagos;
use App\Scales\HamstringTendon;
use App\Scales\Koos;
use App\Scales\NeckDisability;
use App\Scales\QuickDash;
use App\Scales\Tampa;
use App\Scales\Womac;
use App\Scales\Oswestry;
use App\Scales\RolandMorris;
use App\Scales\Scales;
use App\Scales\Sf36;
use App\Scales\SixMinuteWalk;
use App\Scales\TenMeterWalk;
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
        $this->assertSame(['roland_morris', 'achilles', 'oswestry', 'sf36', 'ndi', 'quickdash', 'tsk', 'atrs', 'womac', 'koos', 'visa_h', 'hagos', 'visa_g', 'prwhe', 'bctq', 'prtee', 'kjoc', 'rcqol', 'fabq', 'csi', 'fash', 'phat', 'hoos', 'cait', 'lefs', 'sbst'], Scales::patientFillable());

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->assertSee('Compilabile dal paziente')
            ->call('updateTableColumnState', 'patient_fillable', 'achilles', false);

        $this->assertSame(['roland_morris', 'oswestry', 'sf36', 'ndi', 'quickdash', 'tsk', 'atrs', 'womac', 'koos', 'visa_h', 'hagos', 'visa_g', 'prwhe', 'bctq', 'prtee', 'kjoc', 'rcqol', 'fabq', 'csi', 'fash', 'phat', 'hoos', 'cait', 'lefs', 'sbst'], Scales::patientFillable());
        $this->assertSame(['roland_morris' => true, 'achilles' => false, 'oswestry' => true, 'sf36' => true, 'ndi' => true, 'quickdash' => true, 'tsk' => true, 'atrs' => true, 'womac' => true, 'koos' => true, 'visa_h' => true, 'hagos' => true, 'visa_g' => true, 'prwhe' => true, 'bctq' => true, 'prtee' => true, 'kjoc' => true, 'rcqol' => true, 'fabq' => true, 'csi' => true, 'fash' => true, 'phat' => true, 'hoos' => true, 'cait' => true, 'lefs' => true, 'sbst' => true], StudioSetting::query()->first()->data['patient_fillable_scales']);

        // "Invia questionario" of the patient page lists only those.
        $patient = \App\Models\Patient::factory()->create();
        $page = Livewire::withQueryParams(['tab' => 'valutazioni'])
            ->test(\App\Filament\Resources\Patients\Pages\ViewPatient::class, ['record' => $patient->getRouteKey()]);
        $this->assertSame(['roland_morris', 'oswestry', 'sf36', 'ndi', 'quickdash', 'tsk', 'atrs', 'womac', 'koos', 'visa_h', 'hagos', 'visa_g', 'prwhe', 'bctq', 'prtee', 'kjoc', 'rcqol', 'fabq', 'csi', 'fash', 'phat', 'hoos', 'cait', 'lefs', 'sbst'], collect($page->instance()->questionnaireSheets())->pluck('key')->all());
        // Three dots › "Descrizione scala": the same description as in Schede di valutazione.
        $oswestry = collect($page->instance()->questionnaireSheets())->firstWhere('key', 'oswestry');
        $this->assertStringContainsString('Cosa valuta', $oswestry['description']);
        $this->assertStringContainsString(e(\App\Scales\Oswestry::assesses()), $oswestry['description']);
        $page->assertSee('Descrizione scala');
        // The filter "Sottocategoria" (instead of "Ordina"): only the subcategories of the sheets it can send.
        $subcategories = $page->instance()->questionnaireSubcategories();
        $this->assertContains('Rachide › Lombare', $subcategories['Rachide']);
        $this->assertArrayNotHasKey('Neurologia', $subcategories);
        $this->assertSame('Rachide › Lombare', $oswestry['subcategory']);
        $page->assertSee('Sottocategoria:');
        // Every scale has its "Tempo", the last line after "Compilazione".
        foreach (\App\Scales\Scales::all() as $scale) {
            $this->assertNotNull($scale::completionTime(), $scale);
        }
        $this->assertMatchesRegularExpression('#<dt>Compilazione</dt>.*?</div>\s*<div><dt>Tempo</dt><dd>Circa 10 minuti</dd>#s', view('filament.gestionale.scales.description', ['scale' => \App\Scales\Tinetti::class])->render());
        $page->call('sendQuestionnaire', 'achilles', 'email')->assertNotified('Scheda non trovata');
    }

    #[Test]
    public function theScalesAreWrittenInCodeAndOnlyPreviewed(): void
    {
        $page = Livewire::test(SchedeDiValutazione::class)->set('tab', 'library');

        // Every scale has one of the categories.
        foreach (Scales::all() as $scale) {
            $this->assertContains($scale::category(), \App\Scales\Scale::CATEGORIES, $scale);
            $this->assertContains($scale::subcategory(), \App\Scales\Scale::SUBCATEGORIES[$scale::category()], $scale);
            $this->assertNotSame('', $scale::assesses().$scale::population(), $scale);
        }
        $this->assertSame(\App\Scales\Scale::CATEGORIES, array_keys(\App\Scales\Scale::SUBCATEGORIES));
        $page->assertSee(['Categoria', 'Rachide', 'Arto inferiore', 'Sottocategoria', 'Lombare', 'Caviglia e piede', 'Cosa valuta', 'Popolazione', 'Lombalgia comune, cioè con disabilità lieve-moderata', 'Lombalgia con disabilità medio-alta', 'Severità, monitoraggio del trattamento'])
            ->sortTable('category')
            ->assertCanSeeTableRecords(['hagos', 'fash', 'hoos', 'phat', 'visa_g', 'visa_h', 'atrs', 'cait', 'achilles', 'lefs', 'koos', 'womac', 'quickdash', 'prtee', 'bctq', 'prwhe', 'kjoc', 'rcqol', 'fabq', 'tsk', 'csi', 'tinetti', 'tug', 'walk_10m', 'walk_6min', 'fugl_meyer', 'tct', 'updrs', 'mas', 'ndi', 'oswestry', 'roland_morris', 'sbst', 'sf36'], inOrder: true);
        // Filter by category and subcategory.
        $page->filterTable('category', ['value' => 'Rachide'])
            ->assertCountTableRecords(4)
            ->assertCanNotSeeTableRecords(['achilles'])
            ->filterTable('category', ['value' => 'Neurologia'])
            ->assertCountTableRecords(4)
            ->assertCanSeeTableRecords(['tct', 'mas', 'updrs', 'fugl_meyer'])
            ->filterTable('category', ['value' => 'Autonomia (ADL)'])
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords(['barthel'])
            ->filterTable('category', ['value' => 'Cardiorespiratorio'])
            ->assertCountTableRecords(0)
            ->resetTableFilters()
            ->assertCountTableRecords(36)
            ->filterTable('category', ['subcategory' => 'Rachide › Lombare'])
            ->assertCountTableRecords(3)
            ->assertCanSeeTableRecords(['oswestry', 'roland_morris', 'sbst'])
            ->filterTable('category', ['subcategory' => 'Arto inferiore › Generale'])
            ->assertCountTableRecords(1)
            ->assertCanSeeTableRecords(['lefs'])
            ->filterTable('category', ['value' => 'Arto superiore', 'subcategory' => 'Arto superiore › Generale'])
            ->assertCanSeeTableRecords(['quickdash'])
            ->assertCountTableRecords(1)
            ->resetTableFilters()
            ->assertCountTableRecords(36);

        // The subcategories follow the category chosen: only its own, all (grouped) without one.
        $this->assertSame(['Rachide › Lombare' => 'Lombare', 'Rachide › Cervicale' => 'Cervicale'], SchedeDiValutazione::subcategoryOptions('Rachide'));
        $this->assertSame(\App\Scales\Scale::CATEGORIES, array_keys(SchedeDiValutazione::subcategoryOptions(null)));
        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->set('tableDeferredFilters.category.subcategory', 'Rachide › Lombare')
            ->set('tableDeferredFilters.category.value', 'Rachide')
            ->assertSet('tableDeferredFilters.category.subcategory', 'Rachide › Lombare')
            ->set('tableDeferredFilters.category.value', 'Arto superiore')
            ->assertSet('tableDeferredFilters.category.subcategory', null);

        // No editor for the scales: only "Anteprima".
        $page->assertCountTableRecords(36)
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
            ->assertSee(['Roland and Morris Disability Questionnaire', 'Valutazione Tendinopatia Achillea (VISA-A)'])
            ->mountTableAction('preview', 'achilles')
            ->assertMountedActionModalSee(['Scala di valutazione', 'Valutazione Tendinopatia Achillea (VISA-A)', 'Ultima modifica 9 dic 2026', '6. Quanti saltelli a una gamba può fare senza aver dolore?', 'Lato affetto', '8A.', 'Oppure', '10C.', 'Parte del terapista', 'Totale:', '/ 100', 'Osservazioni:']);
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
        // Underline and strikethrough of the editor (styleWithCSS) survive the save.
        $this->assertSame('<p><u>a</u> <span style="text-decoration: underline">b</span> <span style="text-decoration: line-through">c</span></p>', \App\Support\TemplateHtml::sanitize('<p><u>a</u> <span style="text-decoration-line: underline;">b</span> <span style="text-decoration-line: line-through;">c</span></p>', true));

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
        Storage::fake('private');

        Livewire::test(EvaluationTemplateEditor::class)
            ->assertSeeHtml('title="Inserisci/modifica immagine"')
            ->assertSee(['Inserisci/modifica immagine', 'Generale', 'Carica', 'Sorgente', 'Descrizione alternativa', 'Larghezza', 'Altezza', 'Trascina qui un', 'Scegli un'])
            ->set('imageUpload', UploadedFile::fake()->image('schema.png', 400, 300))
            ->call('storeImage')
            ->assertHasNoErrors();

        $files = Storage::disk('private')->files('template-images');
        $this->assertCount(1, $files);
        $name = basename($files[0]);
        $this->assertMatchesRegularExpression('/^[a-f0-9-]{36}\.png$/', $name);

        // Served behind the login (panel route) to who can use the sheets.
        // The address has no extension (Varnish on Cloudways drops the cookies of the .jpg/.png addresses).
        $uuid = pathinfo($name, PATHINFO_FILENAME);
        $route = TemplateImageController::url($name);
        $this->assertSame("/gestionale/editor/immagini/{$uuid}", $route);
        $routes = \Illuminate\Support\Facades\Route::getRoutes();
        $this->assertSame('filament.gestionale.template-images.show', $routes->match(Request::create($route))->getName());
        $this->assertSame('filament.gestionale.template-images.show', $routes->match(Request::create($route.'.png'))->getName());
        $request = Request::create($route);
        $request->setUserResolver(fn () => auth()->user());
        $this->assertSame(200, app(TemplateImageController::class)($request, $uuid)->getStatusCode());
        // The old addresses with the extension still work.
        $this->assertSame(200, app(TemplateImageController::class)($request, $name)->getStatusCode());
        try {
            app(TemplateImageController::class)($request, '00000000-0000-0000-0000-000000000000');
            $this->fail('An image that does not exist was served.');
        } catch (HttpException $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }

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
        $this->assertCount(1, Storage::disk('private')->files('template-images'));

        // The Modulistica editor has no image button.
        Livewire::test(\App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor::class)
            ->assertDontSeeHtml('title="Inserisci/modifica immagine"');

        Livewire::test(EvaluationTemplateEditor::class)
            ->set('name', 'Con immagini')
            ->call('save', '<p><img src="/gestionale/editor/immagini/'.$name.'" alt="Schema" width="400" height="300"></p>'
                .'<p><img src="https://example.org/a.png" alt="Fuori" width="abc" height="50" onerror="alert(1)"></p>'
                .'<p><img src="data:image/png;base64,AAAA" alt="Dati"><img src="javascript:alert(1)" alt="Script"><img src="/logout" alt="Altro"></p>');

        $content = EvaluationTemplate::where('name', 'Con immagini')->firstOrFail()->content;
        // An old address with the extension is saved without it.
        $this->assertStringContainsString('<img src="/gestionale/editor/immagini/'.$uuid.'" alt="Schema" width="400" height="300" />', $content);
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
                'Roland and Morris Disability Questionnaire', 'Ultima modifica 9 dic 2026',
                'A causa della schiena', '1. Resto a casa per la maggior parte del tempo', 'pensa a te stesso OGGI',
                '24. Sto a letto la maggior parte del tempo',
                'Parte del terapista', 'Non visibile al paziente', 'Totale:', '/ 24', 'Osservazioni:',
                'Punteggio da 0 (nessuna disabilità) a 24 (disabilità massima)', 'Ostelo et al. 2008',
            ])
            // The authors gave no levels of disability: read over time.
            ->assertMountedActionModalSee(['Interpretazione del risultato', 'si legge confrontandolo nel tempo'])
            ->assertMountedActionModalDontSee(['risposte SI']);

        // Every SI counts 1; no interpretation.
        $this->assertSame(24, count(RolandMorris::questions()));
        $answers = array_fill_keys(RolandMorris::questionKeys(), 'no');
        $this->assertSame([0, null], [RolandMorris::score($answers), RolandMorris::interpretation(0)]);
        foreach (range(1, 12) as $n) {
            $answers['q'.$n] = 'si';
        }
        $this->assertSame(12, RolandMorris::score($answers));
        $this->assertTrue(RolandMorris::isValidAnswer('q1', 'si'));
        $this->assertFalse(RolandMorris::isValidAnswer('q1', 'forse'));
        $this->assertFalse(RolandMorris::isValidAnswer('q25', 'si'));
    }

    #[Test]
    public function theNeckDisabilityIndexIsAPercentageLikeItsSheet(): void
    {
        $this->assertCount(10, NeckDisability::requiredKeys());
        $this->assertSame('Non riesco più a dedicarmi a nessun passatempo.', collect(NeckDisability::questions())->firstWhere('key', 'q10')['options']['5']['label']);

        // The example of the sheet: 22 points in 9 sections = 22 / 45 x 100.
        $answers = ['q1' => '3', 'q2' => '2', 'q3' => '3', 'q4' => '2', 'q5' => '3', 'q6' => '2', 'q7' => '3', 'q8' => '2', 'q9' => '2'];
        $this->assertSame([22, 45], [NeckDisability::score($answers), NeckDisability::answeredMax($answers)]);
        $this->assertSame(48.9, (float) NeckDisability::total($answers));
        // All ten: the points doubled.
        $this->assertSame(44.0, (float) NeckDisability::total($answers + ['q10' => '0']));
    }

    #[Test]
    public function theQuickDashScoresTheQuestionsAndTheOptionalModules(): void
    {
        $this->assertSame(array_map(fn (int $n) => 'q'.$n, range(1, 11)), QuickDash::requiredKeys());
        $answers = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 11)), '3');
        $answers['q1'] = '1';

        // (mean of the answers - 1) x 25: answers 1 + 3 x 10 = 31 / 11 = 2,82 -> 45,5.
        $scores = QuickDash::domainScores($answers);
        $this->assertSame(45.5, (float) $scores['disability']['score']);
        $this->assertNull($scores['work']['score']);
        // At least 10 of 11 answers; a module needs all four.
        unset($answers['q11']);
        $this->assertSame(45.0, (float) QuickDash::domainScores($answers)['disability']['score']);
        unset($answers['q10']);
        $this->assertNull(QuickDash::domainScores($answers)['disability']['score']);
        $this->assertNull(QuickDash::domainScores(['q12' => '5', 'q13' => '5', 'q14' => '5'])['work']['score']);
        $this->assertSame(100.0, (float) QuickDash::domainScores(['q12' => '5', 'q13' => '5', 'q14' => '5', 'q15' => '5'])['work']['score']);
        $this->assertFalse(QuickDash::showTotal());
    }

    #[Test]
    public function theAtrsIsTheSumOfTenAnswersFrom0To10(): void
    {
        $this->assertSame(100, AchillesRupture::maxScore());
        $this->assertSame(10, count(AchillesRupture::requiredKeys()));
        $answers = array_fill_keys(AchillesRupture::questionKeys(), '7');
        $answers['q10'] = '2';
        $this->assertSame(65, AchillesRupture::total($answers));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'atrs')
            ->assertMountedActionModalSee(['1. Ha delle limitazioni dovute alla diminuzione della forza del polpaccio/tendine di achille/piede?', '10. E’ limitato quando esegue lavori pesanti?', '0 = grave limitazione, 10 = nessuna limitazione', 'Totale:', '/ 100']);
    }

    #[Test]
    public function theVisaHIsAnUnofficialTranslationWithANoteForThePhysiotherapist(): void
    {
        $this->assertSame(100, HamstringTendon::maxScore());
        $answers = array_fill_keys(['q1', 'q2', 'q3', 'q4', 'q5', 'q6'], '10') + ['q7' => '10', 'q8' => 'a4'];
        $this->assertSame(100, HamstringTendon::total($answers));
        $this->assertSame(10, collect(HamstringTendon::questions())->firstWhere('key', 'q8')['options']['c4']['score']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'visa_h')
            ->assertMountedActionModalSee(['regione del gluteo', '8A.', 'Più di 90 minuti', 'Nota per il terapista:', 'NON ufficiale', '/ 100']);

        // Never on the page of the patient.
        $patient = \App\Models\Patient::factory()->create(['birth_date' => '1980-01-15']);
        [, $token] = \App\Models\QuestionnaireRequest::issue($patient, 'visa_h', 'email');
        auth()->logout();
        $this->post("/questionario/{$token}/verifica", ['birth_date' => '1980-01-15']);
        $this->get("/questionario/{$token}")->assertOk()->assertSee('regione del gluteo')->assertDontSee(['Nota per il terapista', 'NON ufficiale', 'Claude']);
    }

    #[Test]
    public function theBostonCarpalTunnelHasTwoMeansFrom1To5(): void
    {
        $this->assertSame(19, count(BostonCarpalTunnel::questions()));
        $answers = array_fill_keys(BostonCarpalTunnel::questionKeys(), '1');
        $answers['q1'] = '5';
        $answers['q12'] = '3';
        $answers['q13'] = '4';
        $domains = BostonCarpalTunnel::domainScores($answers);
        // Symptoms: (5 + 10 x 1) / 11 = 1,4; function: (3 + 4 + 6 x 1) / 8 = 1,6.
        $this->assertEquals([1.4, 5], [$domains['symptoms']['score'], $domains['symptoms']['max']]);
        $this->assertEquals([1.6, 5], [$domains['function']['score'], $domains['function']['max']]);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'bctq')
            ->assertMountedActionModalSee(['1ª Parte', 'a. Quanto è forte il dolore', 'l. Quante volte ti ha svegliato', '2ª Parte', '8. Fare il bagno e vestirsi', 'Impossibilità', 'Gravità dei sintomi (a-m)', '/ 5']);
    }

    #[Test]
    public function theTrunkControlTestIsFrom0To100(): void
    {
        $this->assertSame(100, TrunkControl::maxScore());
        $this->assertTrue(TrunkControl::therapistOnly());
        $this->assertNotContains('tct', Scales::patientFillable());
        $this->assertSame(62, TrunkControl::total(['q1' => '12', 'q2' => '25', 'q3' => '25', 'q4' => '0']));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'tct')
            ->assertMountedActionModalSee(['Paziente disteso sul lettino.', '1. Rotolare verso il lato malato', 'Capace di completare normalmente', '(25)', '(12)', 'Totale:', '/ 100']);
    }

    #[Test]
    public function theTinettiIsDoneByThePhysiotherapist(): void
    {
        $this->assertSame(28, Tinetti::maxScore());
        $this->assertTrue(Tinetti::therapistOnly());
        $this->assertFalse(Tinetti::isPerformanceTest());
        $this->assertNotContains('tinetti', Scales::patientFillable());
        // The last answer of each question is the best one.
        $best = [];
        foreach (Tinetti::questions() as $question) {
            $best[$question['key']] = (string) count($question['options']);
        }
        $scores = Tinetti::domainScores($best);
        $this->assertSame([28, 16, 12], [Tinetti::total($best), $scores['balance']['max'], $scores['gait']['max']]);
        $this->assertSame('Da 24 a 28: rischio di caduta basso', Tinetti::interpretation(28)['label']);
        $this->assertSame('Da 0 a 18: rischio di caduta alto', Tinetti::interpretation(18)['label']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'tinetti')
            ->assertMountedActionModalSee(['EQUILIBRIO', 'ANDATURA', '8a. Girarsi di 360°: passi', '11d. Lunghezza ed altezza passo', 'Equilibrio (1-9)', '/ 16', '/ 12', '/ 28', 'Da 19 a 23']);
    }

    #[Test]
    public function theStartBackHasATotalAndAPsychosocialSubscore(): void
    {
        $this->assertSame(9, StartBack::maxScore());
        $answers = ['q1' => '2', 'q2' => '2', 'q3' => '1', 'q4' => '2', 'q5' => '2', 'q6' => '2', 'q7' => '1', 'q8' => '2', 'q9' => '3'];
        // Question 9: "Moderatamente" is 0.
        $this->assertSame(6, StartBack::total($answers));
        $this->assertSame(3, StartBack::domainScores($answers)['psychosocial']['score']);
        $this->assertSame(4, StartBack::domainScores(['q9' => '4'] + $answers)['psychosocial']['score']);
        $this->assertSame(5, StartBack::domainScores($answers)['psychosocial']['max']);
        // Total 6, psychosocial 3: medium; psychosocial 4: high; total 3: low.
        $this->assertSame('Rischio MEDIO (totale da 4 a 9 e punteggio psicosociale da 0 a 3)', StartBack::interpretation(6, $answers)['label']);
        $this->assertSame('Rischio ALTO (punteggio psicosociale da 4 a 5)', StartBack::interpretation(7, ['q9' => '4'] + $answers)['label']);
        $low = ['q1' => '2', 'q2' => '2', 'q3' => '2', 'q4' => '1', 'q5' => '1', 'q6' => '1', 'q7' => '1', 'q8' => '1', 'q9' => '1'];
        $this->assertSame('Rischio BASSO (totale da 0 a 3)', StartBack::interpretation(StartBack::total($low), $low)['label']);
        $this->assertNull(StartBack::interpretation(null, []));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'sbst')
            ->assertMountedActionModalSee(['1. Qualche volta il mio mal di schiena', 'In accordo', 'Estremamente', 'Totale:', '/ 9', 'Punteggio parziale psicosociale (5-9)', '/ 5', 'Rischio ALTO (punteggio psicosociale da 4 a 5)']);
    }

    #[Test]
    public function theCaitScoresEachAnkleFrom0To30(): void
    {
        $this->assertCount(18, Cait::questions());
        // The first answer is always the best one.
        $best = array_fill_keys(Cait::questionKeys(), '1');
        $scores = Cait::domainScores($best);
        $this->assertSame([[30, 30], [30, 30]], [[$scores['left']['score'], $scores['left']['max']], [$scores['right']['score'], $scores['right']['max']]]);
        // Right ankle: pain when walking on flat ground (0), "never rolled my ankle" for 8 and 9 (3 + 3).
        $right = ['q10' => '6', 'q17' => '5', 'q18' => '5'] + $best;
        $this->assertSame(25, Cait::domainScores($right)['right']['score']);
        unset($right['q1']);
        $this->assertNull(Cait::domainScores($right)['left']['score']);
        $this->assertFalse(Cait::showTotal());

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'cait')
            ->assertMountedActionModalSee(['Caviglia SINISTRA', 'Caviglia DESTRA', '1. Provo dolore alla caviglia', 'Non mi si è mai girata la caviglia', 'Caviglia sinistra', '/ 30', '24,75'])
            ->assertMountedActionModalDontSee('Totale:');
    }

    #[Test]
    public function theLefsIsFrom0To80WithTheAffectedLimb(): void
    {
        $scored = array_filter(Lefs::questions(), fn (array $question) => $question['number'] !== null);
        $this->assertCount(20, $scored);
        $this->assertSame(80, Lefs::maxScore());
        $best = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 20)), '4');
        $this->assertSame(80, Lefs::total($best));
        $this->assertSame(60, Lefs::total(['side' => 'destro'] + array_fill_keys(array_keys($best), '3')));
        $this->assertNotContains('side', Lefs::requiredKeys());
        $this->assertContains('lefs', Scales::patientFillable());

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'lefs')
            ->assertMountedActionModalSee(['Arto interessato', 'Gentile Signore/Signora, siamo interessati a sapere se Lei', 'Le chiediamo cortesemente di indicare una risposta per ogni attività.', 'Oggi, Lei ha o potrebbe avere qualche difficoltà in attività come:', '1. Svolgere le sue abituali attività di lavoro', '20. Girarsi nel letto.', 'Difficoltà estrema o impossibile', 'Nessuna difficoltà', 'NON ufficiale', '/ 80']);
    }

    #[Test]
    public function theModifiedAshworthHasATotalForEachLimb(): void
    {
        $this->assertTrue(Ashworth::therapistOnly());
        $this->assertNotContains('mas', Scales::patientFillable());
        $this->assertSame([], Ashworth::requiredKeys());
        // Answers 1-6 = grades 0, 1, 1+, 2, 3, 4; 1+ counts 1.5.
        $upper = ['q1' => '3', 'q2' => '2', 'q3' => '1', 'q4' => '6', 'q5' => '4'];
        $scores = Ashworth::domainScores($upper);
        $this->assertSame(8.5, (float) $scores['upper']['score']);
        $this->assertSame([20, 12], [$scores['upper']['max'], $scores['lower']['max']]);
        // The lower limb not assessed: no total.
        $this->assertNull($scores['lower']['score']);
        $this->assertSame(9, Ashworth::domainScores(['q6' => '5', 'q7' => '5', 'q8' => '5'])['lower']['score']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'mas')
            ->assertMountedActionModalSee(['Arto superiore', '1. Gran Pettorale', 'Abduzione ed extrarotazione della spalla.', '5. Flessori superficiali delle dita', 'Arto inferiore', '1. Flessione dorsale', '3. Flessione d’anca', '1+ – Lieve aumento', '4 – Parte/i interessata/e rigida/e', 'Totale arto superiore', 'Totale arto inferiore', 'sempre in posizione supina'])
            ->assertMountedActionModalDontSee('Totale:');
    }

    #[Test]
    public function thePiriformisScoreIsFrom0To12WithThreeBands(): void
    {
        $scale = \App\Scales\Piriformis::class;
        $this->assertTrue($scale::therapistOnly());
        $this->assertNotContains('pms', Scales::patientFillable());
        $this->assertSame(12, $scale::maxScore());
        $this->assertCount(12, $scale::requiredKeys());
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumns('scale_pms', ['patient_id', 'q1', 'q12', 'notes', 'filled_by']));

        $answers = fn (int $yes) => array_combine(array_map(fn (int $n) => 'q'.$n, range(1, 12)), array_map(fn (int $n) => $n <= $yes ? 'si' : 'no', range(1, 12)));
        $this->assertSame(12, $scale::total($answers(12)));
        $this->assertSame('8 o più: probabile', $scale::interpretation($scale::total($answers(8)))['label']);
        $this->assertSame('Da 6 a 7: poco probabile', $scale::interpretation($scale::total($answers(7)))['label']);
        $this->assertSame('Da 6 a 7: poco probabile', $scale::interpretation($scale::total($answers(6)))['label']);
        $this->assertSame('Meno di 6: non presa in considerazione', $scale::interpretation($scale::total($answers(5)))['label']);
        $this->assertSame('Meno di 6: non presa in considerazione', $scale::interpretation(0)['label']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'pms')
            ->assertMountedActionModalSee(['1. Dolore gluteo uni- o bilaterale', '4. Manovra di Lasègue negativa', 'Dolore gluteo in corrispondenza della proiezione del muscolo piriforme, riprodotto da:', '7. Manovre di stiramento (FAIR, Freiberg, HCLK)', '8. Manovre di contrazione contro resistenza (Beatty)', 'Sciatalgia (territorio L5, S1 o tronculare)', '12. Assenza di irradiazione perineale', '8 o più: probabile', '/ 12'], false);
    }

    #[Test]
    public function theBarthelIndexIsFrom0To100(): void
    {
        $this->assertTrue(Barthel::therapistOnly());
        $this->assertSame(100, Barthel::maxScore());
        $best = ['q1' => '10', 'q2' => '10', 'q3' => '5', 'q4' => '5', 'q5' => '10', 'q6' => '10', 'q7' => '15', 'q8' => '10', 'q9' => '15', 'q10' => '10'];
        $this->assertSame(100, Barthel::total($best));
        $this->assertSame(75, Barthel::total(['q7' => '5', 'q9' => '5', 'q10' => '5'] + $best));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'barthel')
            ->assertMountedActionModalSee(['registra che cosa fa il paziente e non cosa potrebbe fare', '1. Alimentazione', '7. Spostamenti: trasferimento sedia-letto', 'Indipendente per &gt; 45 m', '10. Salire o scendere le scale', '/ 100'], false);
    }

    #[Test]
    public function theUpdrsHasFourPartsHoehnYahrAndSchwabEngland(): void
    {
        $this->assertTrue(Updrs::therapistOnly());
        $this->assertSame(147, Updrs::maxScore());
        $this->assertSame([], Updrs::requiredKeys());
        $answers = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 31)), '2') + ['hoehn_yahr' => '2.5', 'schwab_england' => '70'];
        $scores = Updrs::domainScores($answers);
        $this->assertSame([8, 26, 28], [$scores['mentation']['score'], $scores['adl']['score'], $scores['motor']['score']]);
        $this->assertSame([16, 52, 56, 23], array_column($scores, 'max'));
        // Part IV not assessed: no score for it; Hoehn and Yahr and Schwab and England are not in the total.
        $this->assertNull($scores['complications']['score']);
        $this->assertSame(62, Updrs::total($answers));
        $this->assertTrue(Updrs::isValidAnswer('hoehn_yahr', '1.5'));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'updrs')
            ->assertMountedActionModalSee(['I. Capacità cognitive, comportamento e umore', '1. Deterioramento mentale', 'II. Attività della vita quotidiana', '14. Freezing durante la marcia', 'III. Valutazione motoria', '19. Espressione facciale', 'Il paziente percuote il pollice', 'A. Discinesie', 'B. Fluttuazioni cliniche', '42. Il paziente ha ipotensione ortostatica sintomatica?', 'V. Stadio di Hoehn e Yahr modificato', 'Stadio 2,5', 'Schwab e England', '100% – Completamente indipendente', '/ 147']);
    }

    #[Test]
    public function theTimedUpAndGoIsTheMeanTimeWithTheFallRisk(): void
    {
        $this->assertTrue(TimedUpAndGo::isPerformanceTest());
        $this->assertTrue(TimedUpAndGo::therapistOnly());
        $answers = ['aid' => 'Bastone', 'trial_1' => '14.20', 'trial_2' => '13.80', 'trial_3' => '14.00'];
        $this->assertSame(14.0, TimedUpAndGo::total($answers));
        $this->assertSame('Rischio di caduta: 13,5 s o più', TimedUpAndGo::interpretation(14.0)['label']);
        $this->assertSame('Rischio di caduta: meno di 13,5 s', TimedUpAndGo::interpretation(TimedUpAndGo::total(['trial_1' => '9.50']))['label']);
        $this->assertNull(TimedUpAndGo::total(['aid' => 'Nessuno']));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'tug')
            ->assertMountedActionModalSee(['3 m dalla sedia', 'Prove cronometrate', 'Prova 1', 'Prova 3', 'Tempo medio', '13,5 s o più', 'scritti da Claude']);
    }

    #[Test]
    public function theFuglMeyerHasItsPartsTheMotorScoreAndTheTotal(): void
    {
        $this->assertTrue(FuglMeyer::therapistOnly());
        $this->assertCount(113, FuglMeyer::questions());
        $this->assertSame(226, FuglMeyer::maxScore());
        $this->assertSame(['upper' => 66, 'lower' => 34, 'motor' => 100, 'balance' => 14, 'sensation' => 24, 'rom' => 44, 'pain' => 44], array_map(fn ($domain) => $domain['max'], FuglMeyer::domainScores([])));
        // The upper limb all at the best (reflexes 2): 66; the lower limb not rated: no lower and motor score.
        $upper = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(64, 96)), '2');
        $scores = FuglMeyer::domainScores($upper);
        $this->assertSame(66, $scores['upper']['score']);
        $this->assertNull($scores['lower']['score']);
        $this->assertNull($scores['motor']['score']);
        $this->assertSame(66, FuglMeyer::total($upper));
        $all = array_fill_keys(FuglMeyer::questionKeys(), '2');
        $this->assertSame(226, FuglMeyer::total($all));
        $this->assertSame(100, FuglMeyer::domainScores($all)['motor']['score']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'fugl_meyer')
            ->assertMountedActionModalSee(['Ampiezza articolare (44)', 'Dolore articolare (44)', 'Sensibilità propriocettiva (16)', 'Equilibrio (14)', '(VI) Riflessi (2)', 'punteggio di 6 al punto precedente', 'La matita viene fermamente tenuta', 'Prensione 5', 'Valutazione motoria arto inferiore (34)', 'Forza muscolare quasi normale', 'Punteggio motorio', '/ 226']);
    }

    #[Test]
    public function theHoosHasFiveSubscalesAndNoTotal(): void
    {
        $this->assertCount(40, Hoos::questions());
        $answers = array_fill_keys(Hoos::questionKeys(), '1');
        $scores = Hoos::domainScores($answers);
        $this->assertSame([100.0, 100.0, 100.0, 100.0, 100.0], array_map(fn ($domain) => (float) $domain['score'], array_values($scores)));
        $symptoms = ['s1' => '3', 's2' => '5', 's3' => '4', 's4' => '4', 's5' => '4'];
        $this->assertSame(25.0, (float) Hoos::domainScores($symptoms)['symptoms']['score']);
        unset($symptoms['s5'], $symptoms['s4'], $symptoms['s3']);
        $this->assertNull(Hoos::domainScores($symptoms)['symptoms']['score']);
        $this->assertFalse(Hoos::showTotal());

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'hoos')
            ->assertMountedActionModalSee(['S1. Scrosci, scatti o altri tipi di rumore', 'P10. Camminare su una superficie irregolare', 'SP3. Girarsi facendo perno sulla gamba', 'Q4. In generale', 'Moltissimo', 'Sintomi (S1-S5)', 'Qualità della vita (Q1-Q4)', '/ 100'])
            ->assertMountedActionModalDontSee('Totale:');
    }

    #[Test]
    public function thePhatIsFrom0To100(): void
    {
        $this->assertEquals(100, Phat::maxScore());
        $best = ['q1' => '0', 'q2' => '0', 'q3' => '0', 'q4' => '15', 'q5' => '15', 'q6' => '15', 'q7' => '15', 'q8' => '10'];
        $this->assertEquals(100, Phat::total($best));
        // Pain 9 (90 mm) when sitting scores 1 point (10 - 9).
        $this->assertEquals(91, Phat::total(['q1' => '90'] + $best));
        $this->assertEquals(0, Phat::total(['q1' => '100', 'q2' => '100', 'q3' => '100', 'q4' => '0', 'q5' => '0', 'q6' => '0', 'q7' => '0', 'q8' => '0']));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'phat')
            ->assertMountedActionModalSee(['1A. Stando seduto', '2C. Correre', '11-30 minuti', '3. Quale descrive meglio', '4. Ha dolorabilità locale', 'Più che lieve', 'NON ufficiale', '/ 100']);
    }

    #[Test]
    public function theFashIsFrom0To100(): void
    {
        $this->assertSame(100, Fash::maxScore());
        $best = ['q1' => '10', 'q2' => '10', 'q3' => '10', 'q4' => '10', 'q5' => '10', 'q6' => '10', 'q7' => '10', 'q8' => '10', 'q9' => '10', 'q10' => '10'];
        $this->assertSame(100, Fash::total($best));
        $this->assertSame(95, Fash::total(['q10' => '5'] + $best));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'fash')
            ->assertMountedActionModalSee(['1. Se ha avuto una lesione acuta degli hamstring', 'Programma di allenamento adattato', '9. Riesce a eseguire un esercizio Nordic', 'Riesco a farne tre o più', 'NON ufficiale', '/ 100']);
    }

    #[Test]
    public function theCsiIsPartAFrom0To100(): void
    {
        $this->assertSame(100, CentralSensitization::maxScore());
        $this->assertSame(array_map(fn (int $n) => 'q'.$n, range(1, 25)), CentralSensitization::requiredKeys());
        // Part A: 10 x Spesso (3) + 15 x Mai (0) = 30; part B does not count.
        $answers = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 25)), '1');
        foreach (range(1, 10) as $n) {
            $answers['q'.$n] = '4';
        }
        $answers += ['b3' => 'si', 'b3_year' => '2019'];
        $this->assertSame(30, CentralSensitization::total($answers));
        $this->assertSame('Da 30 a 39: lieve', CentralSensitization::interpretation(30)['label']);
        $this->assertSame('Da 40 a 49: moderato', CentralSensitization::interpretation(40)['label']);
        $this->assertTrue(CentralSensitization::isValidAnswer('b3_year', '2019'));
        $this->assertFalse(CentralSensitization::isValidAnswer('b3_year', '1800'));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'csi')
            ->assertMountedActionModalSee(['Parte A', '1. Al risveglio mi sento stanco', 'Ogni tanto', '25. Ho dolore nella regione pelvica', 'Parte B', '3. Fibromialgia', 'Anno della diagnosi', 'Da 40 a 49: moderato', '/ 100']);
    }

    #[Test]
    public function theFabqHasTwoSubscales(): void
    {
        $this->assertSame(16, count(Fabq::questions()));
        $this->assertSame(range(0, 6), array_keys(Fabq::questions()[0]['options']));
        $answers = array_fill_keys(Fabq::questionKeys(), '6');
        $domains = Fabq::domainScores($answers);
        $this->assertEquals([42, 42], [$domains['work']['score'], $domains['work']['max']]);
        $this->assertEquals([24, 24], [$domains['physical']['score'], $domains['physical']['max']]);
        // Items 1, 8, 13, 14 and 16 do not count.
        $this->assertEquals(0, Fabq::domainScores(['q1' => '6', 'q8' => '6', 'q13' => '6', 'q14' => '6', 'q16' => '6'] + array_fill_keys(['q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q9', 'q10', 'q11', 'q12', 'q15'], '0'))['work']['score']);
        $this->assertFalse(Fabq::isValidAnswer('q1', '7'));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'fabq')
            ->assertMountedActionModalSee(['come piegarsi, sollevare pesi', '1. Il mio dolore è stato causato', 'Le seguenti affermazioni riguardano quanto il suo lavoro', '16. Non penso che riuscirò mai', 'Lavoro (FABQ-W', '/ 42', 'NON ufficiale']);
    }

    #[Test]
    public function everyScaleHasADescriptionInTheMenu(): void
    {
        foreach (Scales::all() as $key => $scale) {
            $this->assertNotEmpty($scale::description(), $key);
        }

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('description', 'oswestry')
            ->assertMountedActionModalSee(['Descrizione scala', 'Oswestry Disability Index (ODI)', 'Rachide › Lombare', 'Cosa valuta', 'Popolazione', 'Questionario, compilabile anche dal paziente', 'Circa 5 minuti', 'Monticone et al., Spine 2009'])
            ->assertMountedActionModalDontSee('Ultima modifica');

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('description', 'walk_6min')
            ->assertMountedActionModalSee(['Test di performance, eseguito dal terapista', 'ATS 2002']);
    }

    #[Test]
    public function theRcQolIsTheMeanOfTheQuestionsAnswered(): void
    {
        $required = array_map(fn (int $n) => 'q'.$n, array_merge(range(1, 16), range(25, 34)));
        $this->assertSame($required, RotatorCuff::requiredKeys());
        // Without work and sport: 25 answers 100 and one 50 -> (2500 + 50) / 26 = 98,1.
        $answers = array_fill_keys($required, '100');
        $answers['q34'] = '50';
        $this->assertEquals(98.1, RotatorCuff::total($answers));
        $domains = RotatorCuff::domainScores($answers);
        $this->assertEquals([100, 100], [$domains['symptoms']['score'], $domains['symptoms']['max']]);
        $this->assertNull($domains['work']['score']);
        $this->assertEquals(90, $domains['social']['score']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'rcqol')
            ->assertMountedActionModalSee(['Sezione A.', '12. Si sveglia dal sonno', 'Ci sono dei problemi fisici', 'passi alla domanda 21', 'Faccia un segno all’estremità sinistra se è inabile', '34. Il problema alla spalla', 'Pienamente abile a socializzare', 'E. Aspetto sociale ed emozionale (30-34)', '/ 100']);
    }

    #[Test]
    public function theKjocIsTheSumOfTenLines(): void
    {
        $this->assertSame(100, Kjoc::maxScore());
        $this->assertSame(array_map(fn (int $n) => 'q'.$n, range(1, 10)), Kjoc::requiredKeys());
        // The mm of the 10 cm line: the score is mm / 10 (85 mm = 8,5).
        $answers = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 10)), '100');
        $answers['q2'] = '40';
        $answers['q3'] = '85';
        $this->assertEquals(92.5, Kjoc::total($answers + ['dominant' => 'd', 'sport' => 'Pallavolo', 'injured' => 'si', 'status' => 'problem']));
        $this->assertSame('92,5', Kjoc::formatScore(Kjoc::total($answers)));
        $this->assertStringContainsString('<strong>8,5</strong> / 10', view('filament.gestionale.scales.scale', ['scale' => Kjoc::class, 'mode' => 'show', 'answers' => $answers])->render());

        // The KJOC saved with 0-10 become mm (same score).
        $patient = \App\Models\Patient::factory()->create();
        $result = \App\Models\Scales\KjocResult::create(['patient_id' => $patient->id, 'q1' => '7', 'q2' => '10', 'sport' => 'Tennis']);
        (require database_path('migrations/2026_12_08_000002_kjoc_answers_in_mm.php'))->up();
        $result->refresh();
        $this->assertSame(['70', '100', 'Tennis'], [$result->q1, $result->q2, $result->sport]);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'kjoc')
            ->assertMountedActionModalSee(['Arto dominante', 'Ambidestro', 'Professionistico serie minori', 'Istruzioni per gli atleti', '4. Quanto instabile', 'No instabilità', '10. In che misura il tuo braccio', '/ 100']);

        // Questions 1-10: a VAS line (a click puts the X, the value 0-10 is estimated), not the numbers.
        foreach (range(1, 10) as $number) {
            $this->assertNotNull(Kjoc::questions()[array_search('q'.$number, array_column(Kjoc::questions(), 'key'))]['vas']);
        }
        $html = view('filament.gestionale.scales.scale', ['scale' => Kjoc::class, 'mode' => 'edit'])->render();
        $this->assertStringContainsString('role="slider"', $html);
        $this->assertStringContainsString('place(\'q1\', $event, 100)', $html);
        $this->assertStringContainsString('Valore stimato', $html);
        $this->assertStringNotContainsString('0 = Non mi sento mai rilassato', $html);
        // The patient sees the line, not the value.
        $patient = view('filament.gestionale.scales.scale', ['scale' => Kjoc::class, 'mode' => 'patient'])->render();
        $this->assertStringContainsString('role="slider"', $patient);
        $this->assertStringContainsString('name="answers[q1]"', $patient);
        $this->assertStringNotContainsString('Valore stimato', $patient);
    }

    #[Test]
    public function theRcQolAndThePhatPainAreVasLinesAsInTheOriginal(): void
    {
        // RC-QOL: all 34 questions; PHAT: only the pain (1A-1C).
        $vas = fn (string $scale) => collect($scale::questions())->filter(fn ($q) => $q['vas'] !== null)->pluck('key')->all();
        $this->assertCount(34, $vas(\App\Scales\RotatorCuff::class));
        $this->assertSame(['q1', 'q2', 'q3'], $vas(\App\Scales\Phat::class));
        // Same values and scores as before (0-10).
        $this->assertSame(100, (int) \App\Scales\Phat::total(['q1' => '0', 'q2' => '0', 'q3' => '0', 'q4' => '15', 'q5' => '15', 'q6' => '15', 'q7' => '15', 'q8' => '10']));
        // PHAT pain in mm: 34 mm = 3,4 -> 6,6 points; 90 mm = 9 -> 1 (the example of the original).
        $this->assertEquals(6.6 + 1 + 10, \App\Scales\Phat::total(['q1' => '34', 'q2' => '90', 'q3' => '0']));
        $this->assertStringContainsString('<strong>3,4</strong> / 10', view('filament.gestionale.scales.scale', ['scale' => \App\Scales\Phat::class, 'mode' => 'show', 'answers' => ['q1' => '34']])->render());
        $patient = \App\Models\Patient::factory()->create();
        $phat = \App\Models\Scales\PhatResult::create(['patient_id' => $patient->id, 'q1' => '3', 'q2' => '10', 'q4' => '15']);
        (require database_path('migrations/2026_12_08_000003_phat_pain_in_mm.php'))->up();
        $phat->refresh();
        $this->assertSame(['30', '100', '15'], [$phat->q1, $phat->q2, $phat->q4]);

        $html = view('filament.gestionale.scales.scale', ['scale' => \App\Scales\Phat::class, 'mode' => 'edit'])->render();
        $this->assertStringContainsString('Segni su ciascuna linea il punto tra 0 e 10 che descrive meglio il suo dolore (0 = nessun dolore, 10 = dolore massimo; un solo segno per linea).', $html);
        $this->assertSame(3, substr_count($html, 'role="slider"'));
        $this->assertStringContainsString('Indichi, con un segno sulla linea, il punto da 0 a 100 che più da vicino rappresenta la sua situazione.', view('filament.gestionale.scales.scale', ['scale' => \App\Scales\RotatorCuff::class, 'mode' => 'preview'])->render());
        $this->assertStringContainsString('(Faccia un segno all’estremità sinistra se è inabile al lavoro a causa della sua spalla)', collect(\App\Scales\RotatorCuff::questions())->firstWhere('key', 'q19')['text']);
        $this->assertStringContainsString('(Faccia un segno all’estremità sinistra se è inabile al lavoro a causa della sua spalla)', collect(\App\Scales\RotatorCuff::questions())->firstWhere('key', 'q20')['text']);
        $this->assertStringStartsWith('Indichi il punto da 0 a 100 che più da vicino descrive', collect(\App\Scales\RotatorCuff::questions())->firstWhere('key', 'q16')['text']);
        $this->assertStringContainsString('/ 100</p>', view('filament.gestionale.scales.scale', ['scale' => \App\Scales\RotatorCuff::class, 'mode' => 'edit'])->render());
        // RC-QOL: a line from 0 to 100, as precise as the original (one point each).
        $this->assertCount(101, collect(\App\Scales\RotatorCuff::questions())->firstWhere('key', 'q1')['options']);
        $this->assertStringContainsString('place(\'q1\', $event, 100)', view('filament.gestionale.scales.scale', ['scale' => \App\Scales\RotatorCuff::class, 'mode' => 'edit'])->render());
        $this->assertEquals(73.5, \App\Scales\RotatorCuff::total(['q1' => '73', 'q2' => '74']));

        // The answers saved as 0-10 become 0-100 (same points).
        $patient = \App\Models\Patient::factory()->create();
        $result = \App\Models\Scales\RotatorCuffResult::create(['patient_id' => $patient->id, 'q1' => '7', 'q2' => '10', 'q3' => '0', 'physical_comments' => 'Nessuno']);
        $migration = require database_path('migrations/2026_12_08_000001_rcqol_answers_from_0_to_100.php');
        $migration->up();
        $result->refresh();
        $this->assertSame(['70', '100', '0', 'Nessuno'], [$result->q1, $result->q2, $result->q3, $result->physical_comments]);
        $this->assertSame(34, substr_count(view('filament.gestionale.scales.scale', ['scale' => \App\Scales\RotatorCuff::class, 'mode' => 'patient'])->render(), 'role="slider"'));
    }

    #[Test]
    public function thePrteeIsPainPlusHalfTheFunction(): void
    {
        $this->assertSame(100, (int) Prtee::maxScore());
        $this->assertSame(['q1', 'q2', 'q3', 'q4', 'q5'], Prtee::requiredKeys());
        // Pain 2 + 6 = 8, function (7 + 10) / 2 = 8,5.
        $this->assertEquals(16.5, Prtee::total(['q1' => '2', 'q5' => '6', 'q6' => '7', 'q15' => '10', 'comments' => 'Tennis']));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'prtee')
            ->assertMountedActionModalSee(['cerchiare il “10”', '1. Dolore nel braccio infortunato', '5. Quando il suo dolore era massimo', 'B. Attività abituali', '15. Attività ricreative o sportive', 'Commenti', '/ 100']);
    }

    #[Test]
    public function thePrwheIsPainPlusHalfTheFunction(): void
    {
        $this->assertSame(100, (int) Prwhe::maxScore());
        $this->assertSame(['q1', 'q2', 'q3', 'q4', 'q5'], Prwhe::requiredKeys());
        // Pain 3 + 4 = 7, function (5 + 4) / 2 = 4,5; the aesthetics do not count.
        $answers = ['q1' => '3', 'q2' => '4', 'q6' => '5', 'q12' => '4', 'importance' => 'molto', 'aesthetics' => '10', 'comments' => 'Cicatrice'];
        $this->assertEquals(11.5, Prwhe::total($answers));
        $domains = Prwhe::domainScores($answers);
        $this->assertEquals([7, 50], [$domains['pain']['score'], $domains['pain']['max']]);
        $this->assertEquals([4.5, 50], [$domains['function']['score'], $domains['function']['max']]);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'prwhe')
            ->assertMountedActionModalSee(['Gentile Signora', '5. Quanto spesso avverte dolore?', '15. Attività ricreative', 'Aspetto estetico (opzionale)', 'Per nulla', 'Commenti', '/ 100']);
    }

    #[Test]
    public function theVisaGIsFrom0To100(): void
    {
        $this->assertSame(100, GlutealTendon::maxScore());
        // Question 1: 0 (nessun dolore) is 10 points.
        $this->assertSame(10, GlutealTendon::total(['q1' => '0']));
        $this->assertSame(0, GlutealTendon::total(['q1' => '10']));
        $best = ['q1' => '0', 'q2' => '10', 'q3' => '10', 'q4' => '10', 'q5' => '10', 'q6' => '10', 'q7' => '10', 'q8' => 'c4'];
        $this->assertSame(100, GlutealTendon::total($best));
        $this->assertSame(6, GlutealTendon::total(['q8' => 'c0']));

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'visa_g')
            ->assertMountedActionModalSee(['si riferisce specificamente al dolore all', '1. Il mio solito dolore all’anca è:', '8C.', '≥ 30 minuti', 'un gradino alla volta', 'Nota per il terapista:', '/ 100']);
    }

    #[Test]
    public function theHagosHasSixSectionsFrom0To100(): void
    {
        $this->assertSame(37, count(Hagos::questions()));
        $this->assertSame([7, 10, 5, 8, 2, 5], array_map(fn ($d) => count($d['items']), array_values(Hagos::domains())));

        // No problems everywhere: the first answer, but "Sempre" (the last) in AF1 and AF2.
        $answers = array_fill_keys(Hagos::questionKeys(), '1');
        $answers['af1'] = $answers['af2'] = '5';
        $this->assertSame([100, 100, 100, 100, 100, 100], array_map(fn ($d) => (int) $d['score'], array_values(Hagos::domainScores($answers))));
        // Physical activity: "A volte" (2) and "Mai" (4) -> 100 - 6 x 100 / 8 = 25; one answer is not enough... with two questions, one is.
        $this->assertSame(25.0, (float) Hagos::domainScores(['af1' => '3', 'af2' => '1'])['activity']['score']);
        $this->assertSame(50.0, (float) Hagos::domainScores(['af1' => '3'])['activity']['score']);
        $this->assertNull(Hagos::domainScores([])['activity']['score']);
        // Symptoms: three answers missing, no score.
        $this->assertNull(Hagos::domainScores(['s1' => '1', 's2' => '1', 's3' => '1', 's4' => '1'])['symptoms']['score']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'hagos')
            ->assertMountedActionModalSee(['S1. Sente fastidio', 'SP6. Portando la gamba con forza', 'AF2.', 'Costantemente', 'Svolgimento di attività fisiche (AF1-AF2)', '/ 100']);
    }

    #[Test]
    public function theKoosHasFiveSubscalesFrom0To100(): void
    {
        $this->assertSame(42, count(Koos::questions()));
        $this->assertSame('s1', Koos::questionKeys()[0]);
        $this->assertSame('domanda SP4', Koos::questionLabel('sp4'));

        // 100 - mean x 25: answers 0 (the first) everywhere = 100; "Sempre" first in S4 and S5.
        $answers = array_fill_keys(Koos::questionKeys(), '1');
        $scores = Koos::domainScores($answers);
        $this->assertSame([100, 100, 100, 100, 100], array_map(fn ($d) => (int) $d['score'], array_values($scores)));
        $this->assertSame('Sempre', collect(Koos::questions())->firstWhere('key', 's4')['options']['1']['label']);
        // Symptoms: answers 2, 4, 3, 3, 3 (0-4) -> 50, 0, 25, 25, 25 -> 25; two answers missing still count, three do not.
        $symptoms = ['s1' => '3', 's2' => '5', 's3' => '4', 's4' => '4', 's5' => '4'];
        $this->assertSame(25.0, (float) Koos::domainScores($symptoms)['symptoms']['score']);
        unset($symptoms['s5']);
        $this->assertNull(Koos::domainScores($symptoms)['symptoms']['score']);
        $this->assertFalse(Koos::showTotal());

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'koos')
            ->assertMountedActionModalSee(['S1. Il suo ginocchio tende a gonfiarsi?', 'SP4. Torcere/fare perno sul ginocchio infortunato', 'Q4. In generale', 'Insopportabile', 'Sintomi (S1-S7)', 'Qualità di vita (Q1-Q4)', '/ 100'])
            ->assertMountedActionModalDontSee('Totale:');
    }

    #[Test]
    public function theWomacHasATotalAndThreeSections(): void
    {
        $this->assertSame([24, 96], [count(Womac::questions()), Womac::maxScore()]);
        $answers = array_fill_keys(Womac::questionKeys(), '2');
        $answers['q1'] = '5';
        $this->assertSame(4 + 23, Womac::total($answers));
        $scores = Womac::domainScores($answers);
        $this->assertSame([[8, 20], [2, 8], [17, 68]], [[$scores['pain']['score'], $scores['pain']['max']], [$scores['stiffness']['score'], $scores['stiffness']['max']], [$scores['function']['score'], $scores['function']['max']]]);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'womac')
            ->assertMountedActionModalSee(['SEZIONE A: DOLORE', 'SEZIONE B: RIGIDITÀ', '24. Fare lavori domestici leggeri?', 'Estrema', 'Totale:', '/ 96', 'Dolore (1-5)', '/ 20']);
    }

    #[Test]
    public function theWalkTestsAreMeasuredByThePhysiotherapist(): void
    {
        $this->assertTrue(TenMeterWalk::isPerformanceTest());
        $this->assertFalse(RolandMorris::isPerformanceTest());

        // 10 m / mean time; the comfortable speed is interpreted.
        $answers = ['comfortable_1' => '12.5', 'comfortable_2' => '11.5', 'fast_1' => '8'];
        $results = TenMeterWalk::resultValues($answers);
        $this->assertSame([12.0, 0.83, 8.0, 1.25], [$results['comfortable_time']['value'], $results['comfortable_speed']['value'], $results['fast_time']['value'], $results['fast_speed']['value']]);
        $this->assertSame('Più di 0,8 m/s', TenMeterWalk::interpretation(TenMeterWalk::total($answers))['label']);
        $this->assertSame('Meno di 0,4 m/s', TenMeterWalk::interpretation(TenMeterWalk::total(['comfortable_1' => '30']))['label']);
        $this->assertNull(TenMeterWalk::total([]));
        $this->assertNull(TenMeterWalk::interpretation(null));
        $this->assertSame(420.0, SixMinuteWalk::total(['distance' => '420']));

        // Measures: decimal comma accepted, within the limits and decimals of the measure.
        $this->assertSame('12.5', TenMeterWalk::normalizeAnswer('comfortable_1', ' 12,5 '));
        $this->assertNull(TenMeterWalk::normalizeAnswer('comfortable_1', ' '));
        $this->assertTrue(TenMeterWalk::isValidAnswer('comfortable_1', '12.55'));
        foreach (['12.555', '0.5', '301', 'abc', '-3', '1e2'] as $wrong) {
            $this->assertFalse(TenMeterWalk::isValidAnswer('comfortable_1', $wrong), $wrong);
        }
        $this->assertTrue(SixMinuteWalk::isValidAnswer('distance', '420'));
        $this->assertFalse(SixMinuteWalk::isValidAnswer('distance', '420.5'));
        $this->assertTrue(SixMinuteWalk::isValidAnswer('dyspnea_after', '0.5'));

        // Never sent to the patient: the switch is off and cannot be turned on.
        $this->assertNotContains('walk_10m', Scales::patientFillable());
        Scales::setPatientFillable('walk_10m', true);
        $this->assertNotContains('walk_10m', Scales::patientFillable());
        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->assertTableColumnStateSet('patient_fillable', false, 'walk_6min')
            ->mountTableAction('preview', 'walk_10m')
            ->assertMountedActionModalSee(['Velocità confortevole (autoselezionata)', 'Prova 1', 'Velocità confortevole', 'm/s', 'Deambulazione nella comunità']);
    }

    #[Test]
    public function theTampaScaleHasATotalAndTwoSubscales(): void
    {
        $this->assertSame(['q1', 'q2', 'q3', 'q5', 'q6', 'q7', 'q9', 'q10', 'q11', 'q13', 'q14', 'q15', 'q17'], Tampa::questionKeys());
        $this->assertSame(52, Tampa::maxScore());
        $answers = array_fill_keys(Tampa::questionKeys(), '2');
        $answers['q1'] = '4';
        $this->assertSame(28, Tampa::total($answers));
        $scores = Tampa::domainScores($answers);
        $this->assertSame([14, 24], [$scores['tsk1']['score'], $scores['tsk1']['max']]);
        $this->assertSame([14, 28], [$scores['tsk2']['score'], $scores['tsk2']['max']]);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'tsk')
            ->assertMountedActionModalSee(['17. Nessuno dovrebbe fare attività fisica quando prova dolore', 'Completo accordo', 'Totale:', '/ 52', 'TSK 1 (1, 2, 10, 14, 15, 17)', '/ 24']);
    }

    #[Test]
    public function theSf36HasEightDomainsFrom0To100(): void
    {
        $questions = collect(Sf36::questions())->keyBy('key');
        $this->assertCount(36, $questions);
        $this->assertSame(['Eccellente', 'Molto buona', 'Buona', 'Passabile', 'Scadente'], array_column($questions['q1']['options'], 'label'));
        $this->assertSame(['1', '2', '3', '4', '5', '6'], array_map('strval', array_keys($questions['q21']['options'])));
        // Every question is in one domain (question 2 alone).
        $this->assertEqualsCanonicalizing(Sf36::questionKeys(), array_merge(...array_column(Sf36::domains(), 'items')));
        $this->assertSame(Sf36::questionKeys(), Sf36::requiredKeys());

        // The best answers: 100 everywhere; the worst: 0.
        $best = ['q1' => '1', 'q2' => '1', 'q20' => '1', 'q21' => '1', 'q22' => '1', 'q32' => '5', 'q33' => '5', 'q34' => '1', 'q35' => '5', 'q36' => '1'];
        foreach (range(3, 12) as $n) {
            $best['q'.$n] = '3';
        }
        foreach (range(13, 19) as $n) {
            $best['q'.$n] = '2';
        }
        foreach ([23, 26, 27, 30] as $n) {
            $best['q'.$n] = '1';
        }
        foreach ([24, 25, 28, 29, 31] as $n) {
            $best['q'.$n] = '6';
        }
        $this->assertSame(array_fill(0, 9, 100.0), array_map('floatval', array_column(Sf36::domainScores($best), 'score')));

        // A domain is the mean of its questions answered: dolore "Moderato" (40) and "Un po'" (50).
        $scores = Sf36::domainScores(['q21' => '4', 'q22' => '3', 'q3' => '1', 'q4' => '2']);
        $this->assertSame(45.0, (float) $scores['bp']['score']);
        $this->assertSame(25.0, (float) $scores['pf']['score']);
        $this->assertNull($scores['mh']['score']);
        $this->assertSame('Dolore fisico', $scores['bp']['label']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'sf36')
            ->assertMountedActionModalSee(['Questionario sullo stato di salute (SF-36)', 'Scelga una risposta per ogni domanda', '36. Godo di ottima salute', 'Per quanto tempo nelle ultime quattro settimane si è sentito…', 'Attività fisica', 'Salute mentale', 'più alto è il punteggio'])
            ->assertMountedActionModalSee(['si legge confrontandolo nel tempo', 'Apolone e Mosconi 1998'])
            ->assertMountedActionModalDontSee(['Totale:']);
    }

    #[Test]
    public function theOswestryIndexIsAPercentageOfTheSectionsAnswered(): void
    {
        $questions = collect(Oswestry::questions())->keyBy('key');
        $this->assertCount(10, $questions);
        $this->assertTrue($questions->every(fn (array $question) => count($question['options']) === 6 && array_column($question['options'], 'score') === [0, 1, 2, 3, 4, 5]));
        // Section 8 ("se pertinente") may stay empty.
        $this->assertSame(['q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q9', 'q10'], Oswestry::requiredKeys());
        $this->assertSame('Il dolore mi impedisce di stare in piedi per più di mezzora.', $questions['q6']['options']['3']['label']);

        // The examples of the index: 16 points of 50 = 32%; without section 8, 16 of 45.
        $answers = ['q1' => '2', 'q2' => '1', 'q3' => '3', 'q4' => '1', 'q5' => '2', 'q6' => '2', 'q7' => '1', 'q8' => '0', 'q9' => '2', 'q10' => '2'];
        $this->assertSame(16, Oswestry::score($answers));
        $this->assertSame(32.0, (float) Oswestry::total($answers));
        $this->assertSame('Da 21% a 40%: disabilità moderata', Oswestry::interpretation(Oswestry::total($answers))['label']);
        unset($answers['q8']);
        $this->assertSame([16, 45], [Oswestry::score($answers), Oswestry::answeredMax($answers)]);
        $this->assertSame(35.6, (float) Oswestry::total($answers));
        $this->assertSame(0, Oswestry::total([]));
        $this->assertSame('Da 0% a 20%: disabilità minima', Oswestry::interpretation(0)['label']);
        $this->assertSame('Da 21% a 40%: disabilità moderata', Oswestry::interpretation(20.5)['label']);
        $this->assertSame('Da 81% a 100%', Oswestry::interpretation(100)['label']);

        Livewire::test(SchedeDiValutazione::class)
            ->set('tab', 'library')
            ->mountTableAction('preview', 'oswestry')
            ->assertMountedActionModalSee(['Oswestry Disability Index (ODI)', 'quanto i suoi problemi alla schiena (o alla gamba) influenzino', '8. Vita sessuale (se pertinente)', 'Il dolore mi impedisce del tutto di avere una vita sessuale.', 'Totale:', '0%', 'Da 61% a 80%: disabilità invalidante']);
    }

    #[Test]
    public function theAchillesTendonScoreFollowsTheOfficialVisaAI(): void
    {
        $questions = collect(AchillesTendon::questions())->keyBy('key');
        $this->assertSame(['side', 'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'comments'], AchillesTendon::questionKeys());
        // "comments" is the only question the patient may leave empty.
        $this->assertSame(array_values(array_diff(AchillesTendon::questionKeys(), ['comments'])), AchillesTendon::requiredKeys());
        $this->assertSame("0 = 100 minuti\n10 = 0 minuti", $questions['q1']['hint']);
        $this->assertSame([0, 2, 3.5, 5], array_column($questions['q7']['options'], 'score'));
        $this->assertSame(['a0', 'a1', 'a2', 'a3', 'a4', 'b0', 'b1', 'b2', 'b3', 'b4', 'c0', 'c1', 'c2', 'c3', 'c4'], array_keys($questions['q8']['options']));
        $this->assertSame([0, 3.5, 7, 10.5, 15], array_column(array_slice($questions['q10']['options'], 0, 5), 'score'));
        $this->assertSame(100, AchillesTendon::maxScore());

        // The best answers add up to 100; one answer for 8 (in A, B or C).
        $best = ['side' => 'destro', 'q7' => '5', 'q8' => 'a4', 'q9' => '5', 'q10' => 'a4'] + array_fill_keys(['q1', 'q2', 'q3', 'q4', 'q5', 'q6'], '10');
        $this->assertSame(100.0, (float) AchillesTendon::score($best));
        $this->assertSame(47.5, (float) AchillesTendon::score(['q1' => '5', 'q2' => '6', 'q3' => '5', 'q4' => '6', 'q5' => '5', 'q6' => '4', 'q7' => '3.5', 'q8' => 'b3', 'q9' => '3.5', 'q10' => 'c2']));
        $this->assertSame('51,5', AchillesTendon::formatScore(51.5));
        $this->assertSame('100', AchillesTendon::formatScore(100.0));
        $this->assertFalse(AchillesTendon::isValidAnswer('q7', '4'));
        $this->assertFalse(AchillesTendon::isValidAnswer('q8', 'd0'));
        $this->assertTrue(AchillesTendon::isValidAnswer('comments', 'Fa male al mattino'));
        $this->assertFalse(AchillesTendon::isValidAnswer('comments', str_repeat('a', 2001)));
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

    #[Test]
    public function theTestOrtopediciTabOpensTheSheetInAnotherWindow(): void
    {
        Livewire::test(SchedeDiValutazione::class)
            ->assertSeeInOrder(['Le mie schede', 'Scale di valutazione', 'Test ortopedici'])
            ->assertDontSee('Apri i test ortopedici')
            ->set('tab', 'orthopedic')
            ->assertSee('Apri i test ortopedici')
            ->assertSeeHtml('href="https://docs.google.com/spreadsheets/d/1Lez8u-1l3xRW4K3eaIuWsFQc-qYfduB32CDrm--3s98/edit?usp=drivesdk" target="_blank" rel="noopener noreferrer"');

        Livewire::withQueryParams(['tab' => 'orthopedic'])->test(SchedeDiValutazione::class)->assertSet('tab', 'orthopedic');
    }

    #[Test]
    public function theNdiIsInterpretedWithTheBandsOfVernonAndMior(): void
    {
        $scale = \App\Scales\NeckDisability::class;
        $label = fn (?float $percent) => $scale::interpretation($percent)['label'] ?? null;

        $this->assertSame('Da 0% a 8% (0-4 punti): nessuna disabilità', $label(8));
        $this->assertSame('Da 10% a 28% (5-14 punti): disabilità lieve', $label(10));
        $this->assertSame('Da 10% a 28% (5-14 punti): disabilità lieve', $label(28));
        $this->assertSame('Da 30% a 48% (15-24 punti): disabilità moderata', $label(30));
        $this->assertSame('Da 50% a 68% (25-34 punti): disabilità grave', $label(68));
        $this->assertSame('Da 70% a 100% (35-50 punti): disabilità completa', $label(70));
        // A percent with decimals (a section not answered): 8,9% is still "nessuna".
        $this->assertSame('Da 0% a 8% (0-4 punti): nessuna disabilità', $label(8.9));
        $this->assertStringContainsString('Vernon e Mior', $scale::totalNote());

        // In the sheet: 10 sections, 3 points each -> 30 / 50 = 60%, "grave".
        $answers = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 10)), '3');
        $this->assertEquals(60, $scale::total($answers));
        $this->assertStringContainsString('disabilità grave', view('filament.gestionale.scales.scale', ['scale' => $scale, 'mode' => 'show', 'answers' => $answers])->render());
    }

    #[Test]
    public function theBarthelTheFuglMeyerTheFabqAndTheCaitAreInterpreted(): void
    {
        $label = fn (string $scale, $total, array $answers = []) => array_map(fn (int $i) => $scale::interpretations()[$i]['label'], $scale::holdingInterpretations($total, $answers));

        // Barthel (Shah et al. 1989).
        $this->assertSame(['Da 0 a 20: dipendenza totale'], $label(\App\Scales\Barthel::class, 20));
        $this->assertSame(['Da 61 a 90: dipendenza moderata'], $label(\App\Scales\Barthel::class, 75));
        $this->assertSame(['100: indipendenza'], $label(\App\Scales\Barthel::class, 100));

        // FABQ: one band for each subscale.
        $fabq = \App\Scales\Fabq::class;
        $high = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 16)), '6');
        $this->assertSame(['Attività fisica (FABQ-PA) da 15 a 24: elevate', 'Lavoro (FABQ-W) da 35 a 42: elevate'], $label($fabq, null, $high));
        $low = array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 16)), '0');
        $this->assertSame(['Attività fisica (FABQ-PA) da 0 a 14', 'Lavoro (FABQ-W) da 0 a 34'], $label($fabq, null, $low));
        // Both highlighted in the sheet.
        $html = view('filament.gestionale.scales.scale', ['scale' => $fabq, 'mode' => 'show', 'answers' => $high])->render();
        $this->assertSame(2, substr_count($html, 'gest-scale-range-on'));

        // STarT Back: still one (the high risk wins over the medium one).
        $this->assertCount(1, \App\Scales\StartBack::holdingInterpretations(9, array_fill_keys(array_map(fn (int $n) => 'q'.$n, range(1, 9)), '1')));

        // CAIT and Fugl-Meyer: on their domains.
        foreach ([\App\Scales\Cait::class, \App\Scales\FuglMeyer::class] as $scale) {
            $this->assertNotEmpty($scale::interpretations(), $scale);
            foreach ($scale::interpretations() as $range) {
                $this->assertArrayHasKey($range['on'], $scale::domains(), $scale);
            }
        }
    }

    #[Test]
    public function everyScaleSaysHowToReadTheScore(): void
    {
        foreach (\App\Scales\Scales::all() as $scale) {
            $this->assertNotEmpty($scale::scoreReading(), $scale);
            $html = view('filament.gestionale.scales.scale', ['scale' => $scale, 'mode' => 'show', 'answers' => []])->render();
            $this->assertStringContainsString('Come leggere il punteggio:', $html, $scale);
            // Without bands: read over time.
            $this->assertSame($scale::interpretations() === [], str_contains($html, 'si legge confrontandolo nel tempo'), $scale);
        }

        // Fugl-Meyer 1980: 85-94 moderate, 95-99 slight.
        $labels = array_column(\App\Scales\FuglMeyer::interpretations(), 'label');
        $this->assertContains('Punteggio motorio da 85 a 94: compromissione moderata', $labels);
        $this->assertContains('Punteggio motorio da 95 a 99: compromissione lieve', $labels);
    }

    #[Test]
    public function theTugHasTheGroupsOfTheAuthorsAndTheCutOffOfTheFalls(): void
    {
        $tug = \App\Scales\TimedUpAndGo::class;
        $labels = fn (float $time) => array_map(fn (int $i) => $tug::interpretations()[$i]['label'], $tug::holdingInterpretations($time));

        $this->assertSame(['10 s o meno: mobilità normale', 'Rischio di caduta: meno di 13,5 s'], $labels(8.5));
        $this->assertSame(['Meno di 20 s: mobilità autonoma', 'Rischio di caduta: 13,5 s o più'], $labels(15));
        $this->assertSame(['Da 20 a 29 s: zona grigia', 'Rischio di caduta: 13,5 s o più'], $labels(25));
        $this->assertSame(['30 s o più: mobilità dipendente', 'Rischio di caduta: 13,5 s o più'], $labels(41));
        $this->assertStringContainsString('5 secondi o meno', $tug::scoreReading());

        // Both highlighted in the sheet: one trial of 15 s.
        $html = view('filament.gestionale.scales.scale', ['scale' => $tug, 'mode' => 'show', 'answers' => ['trial_1' => '15']])->render();
        $this->assertSame(2, substr_count($html, 'gest-scale-range-on'));
    }
}
