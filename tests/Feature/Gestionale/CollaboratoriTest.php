<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Calendario;
use App\Filament\Pages\Contabilita;
use App\Filament\Pages\Impostazioni;
use App\Filament\Resources\AccessLogs\AccessLogResource;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Mail\CollaboratorInvitationMail;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\GestionaleMember;
use App\Models\Patient;
use App\Models\PatientEvaluation;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CollaboratoriTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $this->owner = User::factory()->create(['email' => 'owner@example.test']);
        $this->owner->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($this->owner);
    }

    private function member(string $role, array $attributes = []): User
    {
        $user = User::factory()->create();
        GestionaleMember::create(['user_id' => $user->id, 'role' => $role, 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'accepted_at' => now(), ...$attributes]);

        return $user->fresh();
    }

    private function invite(array $data): string
    {
        Mail::fake();

        Livewire::test(Impostazioni::class)
            ->set('tab', 'team')
            ->callAction('inviteCollaborator', $data)
            ->assertHasNoActionErrors();

        $url = null;
        Mail::assertSent(CollaboratorInvitationMail::class, function (CollaboratorInvitationMail $mail) use ($data, &$url) {
            $url = $mail->url;

            return $mail->hasTo(mb_strtolower($data['email'])) && $mail->firstName === $data['first_name'];
        });

        return $url;
    }

    #[Test]
    public function theListShowsTheOwnerAndAnInvitedCollaboratorSetsThePasswordAndGetsIn(): void
    {
        Livewire::test(Impostazioni::class)
            ->set('tab', 'team')
            ->assertSee(['Collaboratori', 'Elenco', 'Compensi', 'Orario Lavorativo', 'owner@example.test', 'Proprietario', 'Aggiungi']);

        $url = $this->invite(['email' => 'Anna@Example.test', 'first_name' => 'Anna', 'last_name' => 'Bianchi', 'color' => '#1E88E5', 'role' => 'collaborator']);

        $user = User::where('email', 'anna@example.test')->firstOrFail();
        $member = $user->gestionaleMember;
        $this->assertTrue($member->isPending());
        $this->assertTrue($member->new_account);
        $this->assertFalse($user->canAccessPanel(Filament::getPanel('gestionale')));
        $this->assertTrue(AccessLog::where('event', 'collaborator_invited')->exists());

        Livewire::test(Impostazioni::class)->set('tab', 'team')->assertSee(['Anna Bianchi', 'Collaboratore', 'Invito inviato il']);

        auth()->logout();
        $this->get($url)->assertOk()->assertSee(['Benvenuto, Anna', 'Scegli la password', 'value="Anna"', 'value="Bianchi"'], false);
        // Nome and Cognome are required, and can be corrected by the collaborator.
        $this->post($url, ['first_name' => '', 'last_name' => '', 'password' => 'Nuova-Password-2026', 'password_confirmation' => 'Nuova-Password-2026'])
            ->assertSessionHasErrors(['first_name', 'last_name']);
        $this->post($url, ['first_name' => 'Anna', 'last_name' => 'Bianchi', 'password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->post($url, ['first_name' => 'Annalisa', 'last_name' => 'Bianchi', 'password' => 'Nuova-Password-2026', 'password_confirmation' => 'Nuova-Password-2026'])->assertOk()->assertSee('Invito accettato');
        $this->assertSame('Annalisa', $user->fresh()->gestionaleMember->first_name);
        $this->assertSame(['Annalisa', 'Bianchi'], [$user->fresh()->profile->name, $user->fresh()->profile->surname]);

        $user->refresh();
        $this->assertTrue(Hash::check('Nuova-Password-2026', $user->password));
        $this->assertTrue($user->canAccessPanel(Filament::getPanel('gestionale')));
        $this->assertTrue($user->isPhysiotherapist());
        $this->assertFalse($user->canManageStudio());

        // The link works once.
        $this->get($url)->assertOk()->assertSee('Invito non valido');
    }

    #[Test]
    public function anExistingAccountJustAcceptsAndAMemberCannotBeInvitedTwice(): void
    {
        $siteUser = User::factory()->create(['email' => 'site@example.test', 'password' => Hash::make('Old-Password-1')]);
        $url = $this->invite(['email' => 'site@example.test', 'first_name' => 'Sara', 'last_name' => 'Neri', 'color' => '#00897B', 'role' => 'accountant']);

        Livewire::test(Impostazioni::class)
            ->set('tab', 'team')
            ->callAction('inviteCollaborator', ['email' => 'site@example.test', 'first_name' => 'X', 'last_name' => 'Y', 'color' => '#00897B', 'role' => 'collaborator'])
            ->assertHasActionErrors(['email']);

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Hai già un account')->assertDontSee('Scegli la password');
        $this->post($url, ['first_name' => 'Sara', 'last_name' => 'Neri'])->assertOk()->assertSee('Invito accettato');

        $this->assertTrue(Hash::check('Old-Password-1', $siteUser->fresh()->password));
        $this->assertTrue($siteUser->fresh()->isAccountant());
    }

    #[Test]
    public function anExpiredInvitationDoesNotWork(): void
    {
        $url = $this->invite(['email' => 'late@example.test', 'first_name' => 'Leo', 'last_name' => 'Verdi', 'color' => '#00897B', 'role' => 'collaborator']);
        $this->travel(GestionaleMember::INVITATION_DAYS + 1)->days();

        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Invito non valido');
        $this->post($url, ['password' => 'Nuova-Password-2026', 'password_confirmation' => 'Nuova-Password-2026']);
        $this->assertNull(User::where('email', 'late@example.test')->first()->gestionaleMember->accepted_at);
    }

    #[Test]
    public function theAccountantSeesAccountingAndRegistryDataButNoHealthData(): void
    {
        $accountant = $this->member('accountant');
        $patient = Patient::factory()->create(['medical_history' => 'Ernia L4-L5']);
        $panel = Filament::getPanel('gestionale');

        $this->actingAs($accountant);
        $this->assertTrue($accountant->canAccessPanel($panel));
        $this->assertTrue(Contabilita::canAccess());
        $this->assertFalse(Calendario::canAccess());
        $this->assertFalse(Impostazioni::canAccess());
        $this->assertFalse(AccessLogResource::canViewAny());
        $this->assertFalse($accountant->can('viewAny', PatientEvaluation::class));
        $this->assertFalse($accountant->can('viewAny', Appointment::class));
        $this->assertFalse($accountant->can('update', $patient));

        Livewire::test(ViewPatient::class, ['record' => $patient->id])
            ->assertSee(['Generali', 'Fatture', 'Consensi'])
            ->assertDontSee(['Valutazioni', 'Diario Trattamenti', 'Anamnesi e privacy', 'Ernia L4-L5'])
            ->set('tab', 'valutazioni')
            ->assertSet('tab', 'generali');
    }

    #[Test]
    public function administratorsManageTheStudioButNotTheOwner(): void
    {
        $admin = $this->member('admin');
        $collaborator = $this->member('collaborator', ['first_name' => 'Marco', 'last_name' => 'Rossi']);
        GestionaleMember::ensureOwners();
        $ownerMember = GestionaleMember::where('user_id', $this->owner->id)->firstOrFail();

        $this->assertTrue($admin->canManageStudio());
        $this->assertFalse($collaborator->canManageStudio());

        $this->actingAs($admin);
        $this->assertTrue(Impostazioni::canAccess());

        // An administrator cannot change the owner.
        Livewire::test(Impostazioni::class)->set('tab', 'team')
            ->mountAction('editMember', ['id' => $ownerMember->id])
            ->assertStatus(403);

        $memberId = $collaborator->gestionaleMember->id;
        Livewire::test(Impostazioni::class)->set('tab', 'team')
            ->callAction('editMember', ['first_name' => 'Marco', 'last_name' => 'Rossi', 'mobile' => '', 'color' => '#D81B60', 'role' => 'accountant'], ['id' => $memberId])
            ->assertHasNoActionErrors();

        $member = GestionaleMember::find($memberId);
        $this->assertSame('accountant', $member->role);
        $this->assertSame('#D81B60', $member->color);
    }

    #[Test]
    public function deactivatingRemovesAccessAndIsLogged(): void
    {
        $collaborator = $this->member('collaborator');
        $member = $collaborator->gestionaleMember;

        $page = Livewire::test(Impostazioni::class)->set('tab', 'team');
        $page->instance()->mountAction('editMember', ['id' => $member->id]);
        (fn () => $this->setMemberActive($member, false))->call($page->instance());

        $this->assertFalse($collaborator->fresh()->canAccessPanel(Filament::getPanel('gestionale')));
        $this->assertTrue(AccessLog::where('event', 'collaborator_deactivated')->exists());

        Livewire::test(Impostazioni::class)->set('tab', 'team')->set('teamStatus', 'inactive')->assertSee('Anna Bianchi');
    }

    #[Test]
    public function workingHoursAreCheckedAndSaved(): void
    {
        GestionaleMember::ensureOwners();
        $member = GestionaleMember::where('user_id', $this->owner->id)->firstOrFail();

        $page = Livewire::test(Impostazioni::class)->set('tab', 'team')->set('teamTab', 'hours')->assertSee(['Orario settimanale', 'Per professionista', 'Per giorno']);

        $this->assertNotNull($page->instance()->saveWorkingHours($member->id, [1 => [['09:00', '13:00'], ['12:00', '15:00']]]));
        $this->assertNotNull($page->instance()->saveWorkingHours($member->id, [1 => [['09:10', '13:00']]]));
        $this->assertNotNull($page->instance()->saveWorkingHours($member->id, [1 => [['13:00', '09:00']]]));
        $this->assertNull($page->instance()->saveWorkingHours($member->id, [1 => [['14:00', '16:00'], ['09:00', '13:00']], 3 => [['08:00', '12:00']]]));

        $this->assertSame([['09:00', '13:00'], ['14:00', '16:00']], $member->fresh()->workingHours()[1]);
        $this->assertSame([], $member->fresh()->workingHours()[2]);
        $this->assertSame([['08:00', '12:00']], GestionaleMember::workingHoursFor($this->owner->id)[3]);
    }

    #[Test]
    public function eventsWithoutTheirOwnColourTakeTheColourOfTheProfessional(): void
    {
        GestionaleMember::ensureOwners();
        GestionaleMember::where('user_id', $this->owner->id)->update(['color' => '#D81B60', 'first_name' => 'Davide', 'last_name' => 'Rossi']);

        $appointment = Appointment::factory()->create(['user_id' => $this->owner->id, 'color' => null]);

        $this->assertSame('#D81B60', Calendario::eventColor($appointment->fresh()));
        $this->assertSame([$this->owner->id => 'Davide Rossi'], Calendario::professionalOptions());
    }
}
