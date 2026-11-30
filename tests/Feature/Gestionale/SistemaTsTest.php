<?php

namespace Tests\Feature\Gestionale;

use App\Enums\TsExpenseType;
use App\Enums\VatCode;
use App\Filament\Pages\SistemaTs;
use App\Models\AccessLog;
use App\Models\TsSetting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SistemaTsTest extends TestCase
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
        $this->actingAs($this->user);
    }

    #[Test]
    public function credentialsAreSavedEncryptedAndNeverSentBack(): void
    {
        Livewire::test(SistemaTs::class)
            ->assertSee(['Sistema TS non configurato', 'Configura Sistema TS'])
            ->mountAction('settings')
            ->assertSchemaStateSet(['expense_type' => TsExpenseType::HealthServices, 'stamp_vat_nature' => 'N2.2'], 'mountedActionSchema0')
            ->callAction(TestAction::make('toggleAdvanced')->schemaComponent('advanced-toggle', schema: 'mountedActionSchema0'))
            ->setActionData(['username' => 'rssmra80a01h501u', 'password' => 'Segreta-123', 'pincode' => '1234567890', 'owner_code' => '120-201-000123'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        Livewire::test(SistemaTs::class)->assertSee(['Credenziali salvate', 'SP - Prestazioni sanitarie', 'N2.2 - Non soggette - altri casi'])->assertDontSee('Segreta-123');

        $setting = TsSetting::firstOrFail();
        $this->assertSame('RSSMRA80A01H501U', $setting->username);
        $this->assertSame('Segreta-123', $setting->password);
        $this->assertSame('120-201-000123', $setting->owner_code);

        $row = DB::table('ts_settings')->first();
        $this->assertStringNotContainsString('Segreta', $row->password);
        $this->assertStringNotContainsString('1234567890', $row->pincode);
        $this->assertStringNotContainsString('Segreta', $setting->toJson());
        $this->assertTrue(AccessLog::where('subject_type', TsSetting::class)->where('event', 'created')->exists());

        // Reopening: the secrets are not in the form; leaving them empty keeps them.
        Livewire::test(SistemaTs::class)
            ->mountAction('settings')
            ->assertSchemaStateSet(['username' => 'RSSMRA80A01H501U', 'password' => null, 'pincode' => null], 'mountedActionSchema0')
            ->setActionData(['expense_type' => 'AA'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $setting->refresh();
        $this->assertSame('Segreta-123', $setting->password);
        $this->assertSame(TsExpenseType::Other, $setting->expense_type);
    }

    #[Test]
    public function requiredFieldsAreChecked(): void
    {
        Livewire::test(SistemaTs::class)
            ->callAction('settings', ['username' => '', 'password' => '', 'pincode' => ''])
            ->assertHasActionErrors(['username', 'password', 'pincode']);
    }

    #[Test]
    public function natureOptionsOnlyListNatures(): void
    {
        $options = VatCode::natureOptions();

        $this->assertSame('N2.2 - Non soggette - altri casi', $options['N2.2']);
        $this->assertSame('N7 - IVA assolta in altro stato UE', $options['N7']);
        $this->assertArrayNotHasKey('22', $options);
    }
}
