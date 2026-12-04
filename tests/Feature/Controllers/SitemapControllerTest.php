<?php

namespace Tests\Feature\Controllers;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SitemapControllerTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    #[Test]
    public function theMenuHasSitemapAndThePageHasTheUpdateButtonAtTheTopRight(): void
    {
        $this->authenticateAsSuperAdmin();

        $response = $this->get('sitemap');

        $response->assertStatus(200);
        $response->assertViewIs('sitemap.show');
        // The menu: "Sitemap" (it was "Show sitemap"), without "Update sitemap".
        $response->assertSee('Sitemap');
        $response->assertDontSee('Show sitemap');
        // "Update sitemap" only once: the button of the page, in the area of the buttons (top right), posting to sitemap.generate.
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, '</svg>
            Update sitemap
        </button>'));
        // The icon with the two circular arrows (the one of the old menu item), on the left of the text.
        $this->assertStringContainsString('d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"', $html);
        $this->assertMatchesRegularExpression('#<div class="float-right">\s*<form action="'.preg_quote(route('sitemap.generate'), '#').'" method="POST">#', $html);
    }
}
