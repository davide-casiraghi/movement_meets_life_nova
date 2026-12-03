<?php

namespace Tests\Feature\Gestionale;

use App\Filament\Pages\Reminders;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RemindersTest extends TestCase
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
    public function theClockIconNextToTheTitleOpensTheTwoTabsUnderConstruction(): void
    {
        $this->assertFalse(Reminders::shouldRegisterNavigation());

        Livewire::test(Reminders::class)
            ->assertSee(['Reminders', 'Scheduled messages', 'Reminders: under construction'])
            ->assertDontSee('Scheduled messages: under construction')
            ->set('tab', 'scheduled')
            ->assertSee('Scheduled messages: under construction')
            ->assertDontSee('Reminders: under construction');

        Livewire::withQueryParams(['tab' => 'other'])->test(Reminders::class)->assertSet('tab', 'reminders');

        $html = view('filament.gestionale.reminders-button')->render();
        $this->assertStringContainsString('href="'.Reminders::getUrl().'"', $html);
        $this->assertStringContainsString('gest-reminders-button', $html);
    }
}
