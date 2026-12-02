<?php

namespace Tests\Feature\Gestionale;

use App\Actions\Fortify\CreateNewUser;
use App\Filament\Pages\Auth\EditProfile;
use App\Http\Livewire\Profile\UpdateProfileInformationForm;
use App\Models\GestionaleMember;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Nome and Cognome of a user: required, saved in the user profile and in Collaboratori. */
class UserNameTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('gestionale'));

        $this->user = User::factory()->create(['email' => 'fisio@example.test']);
        $this->user->assignRole(User::PHYSIOTHERAPIST_ROLE);
        GestionaleMember::ensureOwners();
        $this->actingAs($this->user);
    }

    #[Test]
    public function theGestionaleProfileHasRequiredFirstAndLastName(): void
    {
        Livewire::test(EditProfile::class)
            ->fillForm(['first_name' => '', 'last_name' => ''])
            ->call('save')
            ->assertHasFormErrors(['first_name' => 'required', 'last_name' => 'required'])
            ->fillForm(['first_name' => 'Davide', 'last_name' => 'Casiraghi'])
            ->call('save')
            ->assertHasNoFormErrors();

        $user = $this->user->fresh();
        $this->assertSame(['Davide', 'Casiraghi'], [$user->profile->name, $user->profile->surname]);
        $this->assertSame('Davide Casiraghi', $user->gestionaleMember->fullName());
        $this->assertSame('Davide Casiraghi', $user->getFilamentName());

        // The form opens with the saved names.
        Livewire::test(EditProfile::class)
            ->assertSchemaStateSet(['first_name' => 'Davide', 'last_name' => 'Casiraghi', 'email' => 'fisio@example.test']);
    }

    #[Test]
    public function theSiteProfileHasRequiredFirstAndLastName(): void
    {
        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', ['name' => '', 'surname' => '', 'email' => 'fisio@example.test'])
            ->call('updateProfileInformation')
            ->assertHasErrors(['name', 'surname'])
            ->set('state', ['name' => 'Davide', 'surname' => 'Casiraghi', 'email' => 'fisio@example.test'])
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $user = $this->user->fresh();
        $this->assertSame(['Davide', 'Casiraghi'], [$user->profile->name, $user->profile->surname]);
        $this->assertSame('Davide Casiraghi', $user->gestionaleMember->fullName());

        Livewire::test(UpdateProfileInformationForm::class)
            ->assertSet('state.name', 'Davide')
            ->assertSet('state.surname', 'Casiraghi');
    }

    #[Test]
    public function registeringRequiresFirstAndLastName(): void
    {
        $input = ['name' => 'Mario', 'email' => 'mario@example.test', 'password' => 'Nuova-Password-2026!', 'password_confirmation' => 'Nuova-Password-2026!'];

        try {
            app(CreateNewUser::class)->create($input);
            $this->fail('The surname should be required.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('surname', $e->errors());
        }

        $user = app(CreateNewUser::class)->create($input + ['surname' => 'Rossi']);
        $this->assertSame(['Mario', 'Rossi'], [$user->profile->name, $user->profile->surname]);
    }
}
