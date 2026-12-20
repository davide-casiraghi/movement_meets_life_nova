<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Esercizi;
use App\Filament\Resources\Exercises\ExerciseResource;
use App\Filament\Resources\Exercises\Pages\ExerciseEditor;
use App\Filament\Resources\Exercises\Pages\ExerciseTemplateEditor;
use App\Models\Exercise;
use App\Models\GestionaleMember;
use App\Models\User;
use App\Support\Gestionale\ExerciseAreas;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Esercizi: exercise sheets written in the editor, filtered by Categoria > Sottocategoria > Ambito and by free search. */
class EserciziTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($user);
    }

    #[Test]
    public function theClassificationComesFromTheSheetOfTheAmbiti(): void
    {
        $this->assertCount(13, ExerciseAreas::categories());
        $this->assertSame(['Cervicale', 'Toracico', 'Lombare e lombopelvico', 'Deformità'], array_values(ExerciseAreas::areas('Muscoloscheletrico', 'Rachide')));
        $this->assertSame(101, collect(ExerciseAreas::TREE)->flatten()->count());
        $this->assertTrue(ExerciseAreas::isValid('Muscoloscheletrico', 'Arto inferiore', 'Ginocchio'));
        $this->assertTrue(ExerciseAreas::isValid('Muscoloscheletrico', 'Arto inferiore'));
        $this->assertFalse(ExerciseAreas::isValid('Muscoloscheletrico', 'Arto inferiore', 'Spalla'));
        $this->assertFalse(ExerciseAreas::isValid('Neurologico', 'Rachide'));
    }

    #[Test]
    public function thereIsAnExerciseForEveryPathologyOfTheSheet(): void
    {
        $this->assertSame(271, Exercise::count());
        $this->assertSame(271, Exercise::query()->distinct()->count('name'));
        $this->assertTrue(Exercise::where(['name' => 'Lombalgia aspecifica (acuta e cronica)', 'category' => 'Muscoloscheletrico', 'subcategory' => 'Rachide', 'area' => 'Lombare e lombopelvico'])->exists());
        // Every one in a classification of the dropdowns.
        $this->assertTrue(Exercise::all()->every(fn (Exercise $e) => ExerciseAreas::isValid($e->category, $e->subcategory, $e->area) && $e->area !== null));
    }

    #[Test]
    public function anExerciseIsWrittenInTheEditorWithItsClassification(): void
    {
        Exercise::query()->delete();
        $this->get(Esercizi::getUrl())->assertOk()->assertSee(['Esercizi', 'Progressioni per distretto e patologia', 'Nuova patologia', 'Patologia', 'Nessun esercizio']);
        $this->get(ExerciseResource::getUrl('create'))->assertOk()->assertSee(['Nuova patologia', 'Categoria', 'Sottocategoria', 'Ambito']);

        $editor = Livewire::test(ExerciseEditor::class)
            ->set('name', 'Ponte gluteo')
            ->call('save', '<p>3 serie</p>')
            ->assertReturned(false)
            ->assertNotified('Scegli la categoria')
            ->set('category', 'Muscoloscheletrico')
            ->assertSee('Arto inferiore')
            ->call('save', '<p>3 serie</p>')
            ->assertNotified('Scegli la sottocategoria')
            ->set('subcategory', 'Arto inferiore')
            ->set('area', 'Spalla')
            ->call('save', '<p>3 serie</p>')
            ->assertNotified('Scegli categoria, sottocategoria e ambito dagli elenchi')
            ->set('area', 'Anca')
            ->call('save', '<p>3 serie<script>x</script></p>');
        $this->assertSame(1, Exercise::count());

        $exercise = Exercise::sole();
        $this->assertSame(['Ponte gluteo', 'Muscoloscheletrico', 'Arto inferiore', 'Anca'], [$exercise->name, $exercise->category, $exercise->subcategory, $exercise->area]);
        $this->assertSame('<p>3 serie</p>', $exercise->content);
        $editor->assertRedirect(ExerciseResource::getUrl('edit', ['record' => $exercise]));

        // Choosing another category empties the levels below.
        Livewire::test(ExerciseEditor::class, ['record' => $exercise->id])
            ->assertSet('area', 'Anca')
            ->set('category', 'Neurologico')
            ->assertSet('subcategory', '')
            ->assertSet('area', '');
    }

    #[Test]
    public function aNewPathologyStartsFromTheDefaultTemplateThatCanBeChanged(): void
    {
        $this->get(Esercizi::getUrl())->assertSee(['Edit default template', ExerciseResource::getUrl('template')], false);

        // Until changed: a title for each section.
        $this->get(ExerciseResource::getUrl('template'))->assertOk()->assertSee(['Template di default', 'Torna agli esercizi']);
        $sections = ['Descrizione', 'Segni', 'Sintomi tipici', 'Test', 'Educazione del paziente', 'Esercizi per fasi', 'Accorgimenti'];
        $new = Livewire::test(ExerciseEditor::class)->get('content');
        $this->assertSame(implode('', array_map(fn ($t) => "<h2>{$t}</h2><p><br></p>", $sections)), $new);

        // Changed (and sanitized): the next new pathology starts from it; the saved ones do not change.
        $exercise = Exercise::create(['name' => 'Lombalgia', 'category' => 'Muscoloscheletrico', 'subcategory' => 'Rachide', 'content' => '<p>Mia</p>']);
        Livewire::test(ExerciseTemplateEditor::class)
            ->assertSet('content', $new)
            ->call('save', '<h2>Descrizione</h2><p>Scrivi qui<script>x</script></p>')
            ->assertReturned(true)
            ->assertNotified('Template salvato');
        $this->assertSame('<h2>Descrizione</h2><p>Scrivi qui</p>', Livewire::test(ExerciseEditor::class)->get('content'));
        $this->assertSame('<p>Mia</p>', Livewire::test(ExerciseEditor::class, ['record' => $exercise->id])->get('content'));
        $this->assertSame('<h2>Descrizione</h2><p>Scrivi qui</p>', Livewire::test(ExerciseTemplateEditor::class)->get('content'));

        // "Insert template" in the editor of the sheets (not in the one of the template itself).
        Livewire::test(ExerciseEditor::class, ['record' => $exercise->id])
            ->assertSeeHtml('x-on:click="insertTemplate()"')
            ->call('defaultTemplate')->assertReturned('<h2>Descrizione</h2><p>Scrivi qui</p>');
        Livewire::test(ExerciseTemplateEditor::class)->assertDontSeeHtml('x-on:click="insertTemplate()"');

        // It is not the data of the practice (Impostazioni still proposes the defaults).
        $this->assertFalse(\App\Support\Gestionale\Studio::isSaved());
    }

    #[Test]
    public function theExerciseSheetsHaveTheTabsButtonAndKeepTheTabs(): void
    {
        Livewire::test(ExerciseEditor::class)->assertSeeHtml('x-on:click="insertTabs()"');
        // Only the exercise sheets have it.
        Livewire::test(\App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor::class)->assertDontSeeHtml('x-on:click="insertTabs()"');
        Livewire::test(\App\Filament\Resources\FormTemplates\Pages\FormTemplateEditor::class)->assertDontSeeHtml('x-on:click="insertTabs()"');

        $tabs = '<div class="gest-tabbox" data-field="tabs"><div class="gest-tabbox-bar">'
            .'<span class="gest-tabbox-tab gest-tabbox-tab-on"><span class="gest-tabbox-name">Fase 1</span><span class="gest-tabbox-close">×</span></span>'
            .'<span class="gest-tabbox-tab"><span class="gest-tabbox-name">Fase 2</span><span class="gest-tabbox-close">×</span></span>'
            .'<span class="gest-tabbox-add">+</span></div>'
            .'<div class="gest-tabbox-panel gest-tabbox-panel-on"><p>Ponte</p></div><div class="gest-tabbox-panel"><p>Squat</p></div></div>';

        Livewire::test(ExerciseEditor::class)
            ->set('name', 'Lombalgia')
            ->set('category', 'Muscoloscheletrico')
            ->set('subcategory', 'Rachide')
            ->set('area', 'Cervicale')
            ->call('save', str_replace('<span class="gest-tabbox-name">', '<span class="gest-tabbox-name" contenteditable="true" onclick="x()">', $tabs));

        $this->assertSame(str_replace('+', '&#43;', $tabs), Exercise::where('name', 'Lombalgia')->sole()->content);
    }

    #[Test]
    public function anExerciseIsSavedByItselfEvery15Seconds(): void
    {
        Exercise::query()->delete();
        $editor = Livewire::test(ExerciseEditor::class);
        $this->assertSame(15, $editor->instance()->autosaveSeconds());
        $editor->assertSee('autosave = 15', false);

        // Not complete yet (no title, then no classification): skipped without messages.
        $editor->call('save', '<p>bozza</p>', true)->assertReturned(false)->assertNotNotified()->assertHasNoErrors();
        $editor->set('name', 'Ponte gluteo')->call('save', '<p>bozza</p>', true)->assertReturned(false)->assertNotNotified();
        $this->assertSame(0, Exercise::count());

        // Complete: created quietly, the page stays.
        $editor->set('category', 'Muscoloscheletrico')->set('subcategory', 'Rachide')
            ->call('save', '<p>bozza</p>', true)
            ->assertReturned(true)->assertNoRedirect()->assertNotNotified();
        $exercise = Exercise::sole();
        $editor->assertSet('recordId', $exercise->id);

        // Then the same one is updated.
        $editor->call('save', '<p>3 serie da 10</p>', true);
        $this->assertSame(1, Exercise::count());
        $this->assertSame('<p>3 serie da 10</p>', $exercise->fresh()->content);

        // Modulistica and Schede di valutazione: only with "Salva".
        $this->assertNull((new \App\Filament\Resources\EvaluationTemplates\Pages\EvaluationTemplateEditor)->autosaveSeconds());
    }

    #[Test]
    public function theExercisesAreFilteredByTheThreeDropdownsAndTheSearch(): void
    {
        Exercise::query()->delete();
        $knee = Exercise::create(['name' => 'Squat', 'category' => 'Muscoloscheletrico', 'subcategory' => 'Arto inferiore', 'area' => 'Ginocchio', 'content' => '<p>Carico progressivo</p>']);
        $hip = Exercise::create(['name' => 'Clamshell', 'category' => 'Muscoloscheletrico', 'subcategory' => 'Arto inferiore', 'area' => 'Anca', 'content' => '<p>Elastico</p>']);
        $neck = Exercise::create(['name' => 'Retrazione cervicale', 'category' => 'Muscoloscheletrico', 'subcategory' => 'Rachide', 'area' => 'Cervicale']);
        $balance = Exercise::create(['name' => 'Tandem', 'category' => 'Geriatrico', 'subcategory' => 'Sindromi geriatriche', 'area' => 'Equilibrio e cadute']);

        Livewire::test(Esercizi::class)
            ->assertCanSeeTableRecords([$knee, $hip, $neck, $balance])
            ->filterTable('classification', ['category' => 'Muscoloscheletrico'])
            ->assertCanSeeTableRecords([$knee, $hip, $neck])->assertCanNotSeeTableRecords([$balance])
            ->filterTable('classification', ['category' => 'Muscoloscheletrico', 'subcategory' => 'Arto inferiore'])
            ->assertCanSeeTableRecords([$knee, $hip])->assertCanNotSeeTableRecords([$neck, $balance])
            ->filterTable('classification', ['category' => 'Muscoloscheletrico', 'subcategory' => 'Arto inferiore', 'area' => 'Ginocchio'])
            ->assertCanSeeTableRecords([$knee])->assertCanNotSeeTableRecords([$hip, $neck, $balance])
            ->resetTableFilters()
            // Free search: in the name and in the text.
            ->searchTable('progressivo')
            ->assertCanSeeTableRecords([$knee])->assertCanNotSeeTableRecords([$hip, $neck, $balance])
            ->searchTable('tandem')
            ->assertCanSeeTableRecords([$balance])->assertCanNotSeeTableRecords([$knee]);
    }

    #[Test]
    public function onlyThePhysiotherapistsSeeTheExercises(): void
    {
        $accountant = User::factory()->create();
        GestionaleMember::create(['user_id' => $accountant->id, 'role' => GestionaleMember::ACCOUNTANT, 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'accepted_at' => now()]);
        $accountant->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($accountant->fresh());

        $this->get(Esercizi::getUrl())->assertForbidden();
        $this->get(ExerciseResource::getUrl('create'))->assertForbidden();
    }
}
