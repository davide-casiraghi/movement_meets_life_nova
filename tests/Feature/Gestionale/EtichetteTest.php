<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\Labels\LabelResource;
use App\Filament\Resources\Labels\Pages\ManageLabels;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Models\GestionaleMember;
use App\Models\Label;
use App\Models\Patient;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Etichette: the labels of the patients (header of the patient page), "Gestisci etichette" and the filter of the patients. */
class EtichetteTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $this->user = User::factory()->create();
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($this->user);
    }

    private function page(Patient $patient)
    {
        return Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()]);
    }

    #[Test]
    public function aLabelIsAddedByWritingItAndRemovedWithTheX(): void
    {
        $patient = Patient::factory()->create();

        $this->page($patient)
            ->assertSee(['0 etichette', 'Etichette paziente', 'Nessuna etichetta assegnata.', 'Nuova etichetta...', 'Gestisci etichette'])
            ->call('addLabel', '  Sclerosi   multipla ')
            ->assertSee(['1 etichetta', 'Sclerosi multipla'])
            ->assertDontSee('Nessuna etichetta assegnata.');

        $label = Label::sole();
        $this->assertSame('Sclerosi multipla', $label->name);
        $this->assertSame(Label::PATIENT, $label->type);
        $this->assertTrue($label->is_active);
        // The name is encrypted in the database.
        $this->assertStringNotContainsString('Sclerosi', DB::table('labels')->value('name'));
        $this->assertDatabaseHas('access_logs', ['event' => 'label_added', 'subject_id' => $patient->id]);

        // The same name (case ignored) is the same label; on another patient it is suggested.
        $other = Patient::factory()->create();
        $this->page($other)->assertSee('<option value="Sclerosi multipla">', false)->call('addLabel', 'sclerosi MULTIPLA');
        $this->assertSame(1, Label::count());
        $this->assertSame(2, $label->patients()->count());

        $this->page($patient)
            ->call('removeLabel', $label->id)
            ->assertSee('0 etichette');
        $this->assertSame([$other->id], $label->patients()->pluck('patients.id')->all());
        $this->assertDatabaseHas('access_logs', ['event' => 'label_removed', 'subject_id' => $patient->id]);
    }

    #[Test]
    public function aDisabledLabelIsNotAdded(): void
    {
        $patient = Patient::factory()->create();
        Label::create(['name' => 'Lombalgia', 'type' => Label::PATIENT, 'is_active' => false]);

        $this->page($patient)
            ->assertDontSee('<option value="Lombalgia">', false)
            ->call('addLabel', 'lombalgia')
            ->assertNotified('L’etichetta «Lombalgia» è disattivata');

        $this->assertSame(0, $patient->labels()->count());
    }

    #[Test]
    public function theLabelsAreManagedInGestisciEtichette(): void
    {
        $patient = Patient::factory()->create();
        $this->get(LabelResource::getUrl('index', ['paziente' => $patient->id], panel: 'gestionale'))
            ->assertOk()
            ->assertSee(['Etichette', 'Crea e organizza le etichette da usare per pazienti e eventi nei calendari.', 'Crea etichetta', 'Cerca etichetta...']);

        $page = Livewire::test(ManageLabels::class)
            ->callAction('create', ['name' => 'Sportivo', 'type' => Label::CALENDAR])
            ->assertHasNoActionErrors()
            ->callAction('create', ['name' => 'sportivo', 'type' => Label::CALENDAR])
            ->assertHasActionErrors(['name']);
        $sport = Label::sole();
        $this->assertSame(Label::CALENDAR, $sport->type);

        $old = Label::create(['name' => 'Vecchia', 'type' => Label::PATIENT]);
        $old->patients()->attach($patient->id, ['created_at' => now()]);

        $page = Livewire::test(ManageLabels::class)
            ->assertCanSeeTableRecords([$sport, $old])
            ->assertSee(['Calendario', 'Paziente', 'Attiva'])
            ->searchTable('vecc')
            ->assertCanSeeTableRecords([$old])
            ->assertCanNotSeeTableRecords([$sport])
            ->searchTable(null)
            // Disabled: no more in "Attive", still on the patient.
            ->callTableAction(EditAction::class, $old, ['name' => 'Vecchia', 'is_active' => false])
            ->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$old])
            ->filterTable('status', 'all')
            ->assertCanSeeTableRecords([$sport, $old])
            ->assertSee('Disattivata');
        $this->assertFalse($old->fresh()->is_active);
        $this->assertSame(1, $old->patients()->count());

        $page->callTableAction(DeleteAction::class, $old);
        $this->assertNull($old->fresh());
        $this->assertSame(0, $patient->labels()->count());
    }

    #[Test]
    public function thePatientsAreFilteredByLabel(): void
    {
        [$mario, $anna, $luca] = Patient::factory()->count(3)->create();
        $sm = Label::create(['name' => 'Sclerosi multipla', 'type' => Label::PATIENT]);
        $sport = Label::create(['name' => 'Sportivo', 'type' => Label::PATIENT]);
        $mario->labels()->attach($sm->id, ['created_at' => now()]);
        $anna->labels()->attach($sport->id, ['created_at' => now()]);

        Livewire::test(ListPatients::class)
            ->assertCanSeeTableRecords([$mario, $anna, $luca])
            ->filterTable('labels', [$sm->id])
            ->assertCanSeeTableRecords([$mario])
            ->assertCanNotSeeTableRecords([$anna, $luca])
            ->filterTable('labels', [$sm->id, $sport->id])
            ->assertCanSeeTableRecords([$mario, $anna])
            ->assertCanNotSeeTableRecords([$luca]);
    }

    #[Test]
    public function anAccountantDoesNotSeeTheLabels(): void
    {
        $patient = Patient::factory()->create();
        $patient->labels()->attach(Label::create(['name' => 'Sclerosi multipla', 'type' => Label::PATIENT])->id, ['created_at' => now()]);

        $accountant = User::factory()->create();
        GestionaleMember::create(['user_id' => $accountant->id, 'role' => GestionaleMember::ACCOUNTANT, 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'accepted_at' => now()]);
        $accountant->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($accountant->fresh());

        $this->page($patient)
            ->assertDontSee(['Etichette paziente', 'Sclerosi multipla', '1 etichetta'])
            ->call('addLabel', 'Altra')
            ->assertForbidden();
        $this->get(LabelResource::getUrl('index', panel: 'gestionale'))->assertForbidden();
        Livewire::test(ListPatients::class)->assertTableFilterHidden('labels');
    }
}
