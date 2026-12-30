<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Google Analytics waits for the consent (resources/views/analytics.blade.php). */
class AnalyticsConsentTest extends TestCase
{
    #[Test]
    public function thePageAsksBeforeLoadingAnalytics(): void
    {
        config(['services.google_analytics.id' => 'G-TEST']);
        $html = view('analytics')->render();

        // No tag that the browser would load by itself.
        $this->assertStringNotContainsString('<script async', $html);
        $this->assertStringNotContainsString('src="https://www.googletagmanager.com', $html);
        $this->assertStringContainsString('id="cookie-banner" hidden', $html);
        $this->assertStringContainsString('data-cookie-choice="refused"', $html);
        $this->assertStringContainsString('data-cookie-choice="accepted"', $html);
    }

    #[Test]
    public function withoutAnalyticsThereIsNoBanner(): void
    {
        config(['services.google_analytics.id' => null]);

        $this->assertStringNotContainsString('cookie-banner', view('analytics')->render());
    }
}
