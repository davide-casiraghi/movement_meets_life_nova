<?php

namespace Tests\Feature\Controllers;

use App\Models\StudioSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** "Message me on WhatsApp" in the footer of the site. */
class WhatsAppControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function withoutANumberThePageSaysTheServiceIsUnavailable(): void
    {
        config(['services.whatsapp.number' => null, 'gestionale.studio.phone' => '']);

        $this->get(route('whatsapp'))->assertStatus(503);
    }

    #[Test]
    public function withoutWhatsappNumberThePhoneOfTheStudioInTheEnvIsUsed(): void
    {
        config(['services.whatsapp.number' => null, 'gestionale.studio.phone' => '+39 345 678 9012']);
        StudioSetting::query()->create(['data' => ['mobile' => '333 123 4567']]);

        $this->get(route('whatsapp'))->assertRedirectContains('https://wa.me/393456789012?text=');
    }

    #[Test]
    public function withoutBothTheMobileOfTheStudioIsUsed(): void
    {
        config(['services.whatsapp.number' => null, 'gestionale.studio.phone' => '']);
        StudioSetting::query()->create(['data' => ['mobile' => '333 123 4567']]);

        $this->get(route('whatsapp'))->assertRedirectContains('https://wa.me/393331234567?text=');
    }

    #[Test]
    public function theNumberOfTheEnvComesFirst(): void
    {
        config(['services.whatsapp.number' => '+39 347 000 1111', 'gestionale.studio.phone' => '+39 345 678 9012']);
        StudioSetting::query()->create(['data' => ['mobile' => '333 123 4567']]);

        $this->get(route('whatsapp'))->assertRedirectContains('https://wa.me/393470001111?text=');
    }
}
