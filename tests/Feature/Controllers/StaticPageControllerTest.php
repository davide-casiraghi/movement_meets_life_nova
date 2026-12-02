<?php

namespace Tests\Feature\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class StaticPageControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function itShouldDisplayTheAboutMePageToGuestUser()
    {
        $response = $this->get(route('staticPages.aboutMe'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.aboutMe');
    }

    #[Test]
    public function itShouldDisplayTheTreatmentsPageToGuestUser()
    {
        $response = $this->get(route('staticPages.treatments'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.treatments');
    }

    #[Test]
    public function itShouldDisplayTheTreatmentsLearnMorePageToGuestUser()
    {
        $response = $this->get(route('staticPages.treatmentsLearnMore'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.treatmentsLearnMore');
    }

    #[Test]
    public function itShouldDisplayTheContactImprovisationPageToGuestUser()
    {
        $response = $this->get(route('staticPages.contactImprovisation'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.contactImprovisation');
    }

    #[Test]
    public function itShouldDisplayTheWaterContactPageToGuestUser()
    {
        $response = $this->get(route('staticPages.waterContact'));

        $response->assertStatus(200);
        $response->assertViewIs('pages.waterContact');
    }
}
