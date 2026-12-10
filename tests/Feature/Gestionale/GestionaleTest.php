<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Resources\AccessLogs\AccessLogResource;
use App\Filament\Pages\Impostazioni;
use App\Filament\Resources\AccessLogs\Pages\ListAccessLogs;
use App\Filament\Resources\Patients\Pages\CreatePatient;
use App\Filament\Resources\Patients\Pages\EditPatient;
use App\Filament\Resources\Patients\Pages\ListPatients;
use App\Filament\Resources\Patients\Pages\ViewPatient;
use App\Filament\Resources\Patients\PatientResource;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Models\UserProfile;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use LogicException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GestionaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));
    }

    private function physiotherapist(): User
    {
        $user = User::factory()->create();
        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);

        return $user;
    }

    #[Test]
    public function clinicalFieldsAreEncryptedInTheDatabase(): void
    {
        $patient = Patient::factory()->create(['medical_history' => 'Ernia L4-L5', 'fiscal_code' => 'RSSMRA80A01H501U']);

        $patientRow = DB::table('patients')->find($patient->id);

        $this->assertStringNotContainsString('Ernia', $patientRow->medical_history);
        $this->assertStringNotContainsString('RSSMRA', $patientRow->fiscal_code);
    }

    #[Test]
    public function theSessionsSectionIsGone(): void
    {
        $this->actingAs($this->physiotherapist());

        $this->assertFalse(Schema::hasTable('treatment_sessions'));
        $this->assertFalse(Route::has('filament.gestionale.resources.treatment-sessions.index'));
    }

    #[Test]
    public function clinicalFieldsAreNotSerialized(): void
    {
        $patient = Patient::factory()->create(['medical_history' => 'Ernia L4-L5']);

        $this->assertStringNotContainsString('Ernia', $patient->toJson());
    }

    #[Test]
    public function websiteAdminsWithoutThePhysiotherapistRoleCannotSeeHealthData(): void
    {
        $patient = Patient::factory()->create();
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $this->assertFalse($admin->can('view', $patient));
        $this->assertFalse($admin->can('viewAny', Patient::class));
        $this->assertFalse($admin->can('viewAny', AccessLog::class));
        $this->assertFalse($admin->canAccessPanel(Filament::getPanel('gestionale')));

        $this->actingAs($admin)->get(PatientResource::getUrl('index'))->assertForbidden();
    }

    #[Test]
    public function guestsAreRedirectedToTheLogin(): void
    {
        $this->get(PatientResource::getUrl('index'))->assertRedirect('/gestionale/login');
    }

    #[Test]
    public function physiotherapistWithoutTwoFactorMustSetItUp(): void
    {
        $this->actingAs($this->physiotherapist())
            ->get(PatientResource::getUrl('index'))
            ->assertRedirect(Filament::getPanel('gestionale')->getSetUpRequiredMultiFactorAuthenticationUrl());
    }

    #[Test]
    public function openingAPatientIsLogged(): void
    {
        $user = $this->physiotherapist();
        $patient = Patient::factory()->create();
        $this->actingAs($user);

        Livewire::test(ViewPatient::class, ['record' => $patient->getRouteKey()])->assertOk();
        Livewire::test(EditPatient::class, ['record' => $patient->getRouteKey()])->assertOk();

        $this->assertSame(2, AccessLog::where([
            'event' => 'viewed',
            'user_id' => $user->id,
            'subject_type' => $patient->getMorphClass(),
            'subject_id' => $patient->id,
        ])->count());
    }

    #[Test]
    public function changesAreLoggedWithFieldNamesButNotValues(): void
    {
        $user = $this->physiotherapist();
        $this->actingAs($user);

        $patient = Patient::factory()->create();
        $patient->update(['medications' => 'Ibuprofene']);
        $patient->delete();
        $patient->restore();

        $events = AccessLog::where('subject_id', $patient->id)->pluck('event')->all();
        $this->assertSame(['created', 'updated', 'deleted', 'restored'], $events);

        $updated = AccessLog::where('event', 'updated')->first();
        $this->assertSame(['medications'], $updated->properties['fields']);
        $this->assertStringNotContainsString('Ibuprofene', json_encode(AccessLog::all()->toArray()));
    }

    #[Test]
    public function accessLogsAreAppendOnly(): void
    {
        $log = AccessLog::record('login');

        $this->expectException(LogicException::class);
        $log->update(['event' => 'logout']);
    }

    #[Test]
    public function failedLoginsAreLogged(): void
    {
        auth()->attempt(['email' => 'nessuno@example.com', 'password' => 'sbagliata']);

        $this->assertDatabaseHas('access_logs', ['event' => 'login_failed']);
    }

    #[Test]
    public function backupRefusesToRunWithoutAnEncryptionPassword(): void
    {
        config(['backup.backup.password' => null]);

        $this->assertSame(1, Artisan::call('gestionale:backup'));
    }

    #[Test]
    public function grantAccessCommandAssignsTheRole(): void
    {
        $user = User::factory()->create();

        Artisan::call('gestionale:grant-access', ['email' => $user->email]);
        $this->assertTrue($user->fresh()->isPhysiotherapist());

        Artisan::call('gestionale:grant-access', ['email' => $user->email, '--revoke' => true]);
        $this->assertFalse($user->fresh()->isPhysiotherapist());
    }

    #[Test]
    public function resetTwoFactorCommandClearsTheSecretAndIsLogged(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['app_authentication_secret' => 'SEGRETO', 'app_authentication_recovery_codes' => ['a', 'b']])->save();

        $this->assertSame(0, Artisan::call('gestionale:reset-2fa', ['email' => $user->email, '--force' => true]));

        $user->refresh();
        $this->assertNull($user->app_authentication_secret);
        $this->assertNull($user->app_authentication_recovery_codes);
        $this->assertDatabaseHas('access_logs', ['event' => 'two_factor_reset', 'subject_id' => $user->id]);

        $this->assertSame(1, Artisan::call('gestionale:reset-2fa', ['email' => 'nessuno@example.com', '--force' => true]));
    }

    #[Test]
    public function theDatoColumnShowsTheMainDetailsInATooltip(): void
    {
        $this->actingAs($this->physiotherapist());
        $patient = Patient::factory()->create(['first_name' => 'Mario', 'last_name' => 'Rossi', 'birth_date' => '1980-01-15', 'city' => 'Torino', 'allergies' => 'Lattice']);
        $appointment = Appointment::create([
            'type' => 'work', 'status' => 'scheduled', 'patient_id' => $patient->id, 'user_id' => auth()->id(), 'title' => 'Sessione da 60 minuti',
            'starts_at' => '2026-12-10 08:00:00', 'ends_at' => '2026-12-10 09:00:00', 'notes' => 'Nota riservata',
        ]);
        $patientLog = AccessLog::where('subject_type', $patient->getMorphClass())->where('subject_id', $patient->id)->firstOrFail();
        $appointmentLog = AccessLog::where('subject_type', $appointment->getMorphClass())->where('subject_id', $appointment->id)->firstOrFail();

        $patientTip = AccessLogResource::subjectSummary($patientLog);
        $this->assertSame("Rossi Mario\nNato/a il 15/01/1980\nResidente a Torino\nCellulare {$patient->mobile}", $patientTip);

        $appointmentTip = AccessLogResource::subjectSummary($appointmentLog->fresh());
        $this->assertStringStartsWith("Rossi Mario\nGio 10/12/2026, 09:00-10:00\nSessione da 60 minuti\nOperatore: ", $appointmentTip);
        $this->assertStringEndsWith("\nStato: programmato", $appointmentTip);
        // Never notes or health data.
        $this->assertStringNotContainsString('Lattice', $patientTip.$appointmentTip);
        $this->assertStringNotContainsString('Nota riservata', $appointmentTip);

        $patient->delete();
        $this->assertStringEndsWith("\nArchiviato", AccessLogResource::subjectSummary($patientLog->fresh()));

        // The fourth tab of the Impostazioni; the old address leads there.
        Livewire::withQueryParams(['tab' => 'accessi'])->test(Impostazioni::class)
            ->assertSet('tab', 'accessi')
            ->assertSeeInOrder(['Dati studio', 'Personalizzazioni', 'Collaboratori', 'Registro accessi'])
            ->assertSee('Stato: programmato')->assertDontSee('Lattice');
        Livewire::test(ListAccessLogs::class)->assertRedirect(Impostazioni::getUrl(['tab' => 'accessi']));
    }

    #[Test]
    public function listsAndFormsWork(): void
    {
        $this->actingAs($this->physiotherapist());
        $patient = Patient::factory()->create();

        Livewire::test(ListPatients::class)->assertOk()->assertCanSeeTableRecords([$patient]);
        Livewire::withQueryParams(['tab' => 'accessi'])->test(Impostazioni::class)->assertOk();

        Livewire::test(CreatePatient::class)
            ->fillForm([
                'first_name' => 'Maria', 'last_name' => 'Rossi', 'sex' => 'F', 'notes' => 'Preferisce il mattino', 'fiscal_code' => 'rssmra80a01h501u',
                'address' => 'Via Roma 10', 'city' => 'Roma', 'province' => 'rm', 'postal_code' => '00100',
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $created = Patient::where('last_name', 'Rossi')->firstOrFail();
        $this->assertSame('Preferisce il mattino', $created->notes);
        $this->assertSame('RSSMRA80A01H501U', $created->fiscal_code);

    }

    #[Test]
    public function filamentNameFallsBackToProfileAndEmail(): void
    {
        $user = User::factory()->create();
        $this->assertSame($user->email, $user->getFilamentName());

        UserProfile::factory()->create(['user_id' => $user->id, 'name' => 'Mario', 'surname' => 'Bianchi']);
        $this->assertSame('Mario Bianchi', $user->fresh()->getFilamentName());

        $user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        $this->actingAs($user->fresh());
        Livewire::test(ListPatients::class)->assertOk();
    }

    #[Test]
    public function navigationFollowsTheRequestedOrder(): void
    {
        $this->actingAs($this->physiotherapist());
        $panel = Filament::getPanel('gestionale');

        $labels = collect($panel->getNavigation())
            ->flatMap(fn ($group) => $group->getItems())
            ->map(fn ($item) => $item->getLabel())
            ->values()
            ->all();

        $this->assertSame([
            'Calendario', 'Pazienti', 'Contabilità', 'Sistema TS', 'Modulistica',
            'Schede di valutazione', 'Listino prezzi', 'Prenotazioni online', 'Esercizi', 'Impostazioni',
        ], $labels);

    }

    #[Test]
    public function theSiteButtonIsShownOnlyToSiteEditors(): void
    {
        $user = $this->physiotherapist();
        $this->actingAs($user);

        $this->assertStringNotContainsString('Gestione sito', view('filament.gestionale.site-button')->render());

        $user->assignRole('Admin');
        $html = view('filament.gestionale.site-button')->render();
        $this->assertStringContainsString('Gestione sito', $html);
        $this->assertStringContainsString(route('dashboard.index'), $html);
    }
}
