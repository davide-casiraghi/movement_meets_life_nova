<?php

namespace Tests\Feature\Controllers;

use App\Models\Event;
use App\Models\Organizer;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Quote;
use App\Models\Teacher;
use App\Models\Testimonial;
use App\Models\Venue;
use App\Services\QuoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    #[Test]
    public function theThreeBoxesCountWhatIsPublished(): void
    {
        $user = $this->authenticateAsSuperAdmin();
        Quote::factory()->create(['is_published' => 1, 'show_where' => 'backend']);
        $category = PostCategory::firstOrFail();
        Teacher::factory()->count(3)->create();
        Organizer::factory()->count(3)->create();
        Venue::factory()->count(3)->create();

        // Posts and testimonials: only the current status "published" counts.
        Post::factory()->count(3)->create(['category_id' => $category->id, 'user_id' => $user->id])->each->setStatus('published');
        Post::factory()->create(['category_id' => $category->id, 'user_id' => $user->id])->setStatus('unpublished');
        Post::factory()->create(['category_id' => $category->id, 'user_id' => $user->id]);
        Post::factory()->create(['category_id' => $category->id, 'user_id' => $user->id])->setStatus('published')->setStatus('unpublished');
        Testimonial::factory()->count(2)->create()->each->setStatus('published');
        Testimonial::factory()->create()->setStatus('unpublished');
        Event::factory()->count(4)->create(['is_published' => 1]);
        Event::factory()->count(2)->create(['is_published' => 0]);

        $response = $this->get(route('dashboard.index'))->assertOk();

        $response->assertViewHas('totalPosts', 3)
            ->assertViewHas('totalEvents', 4)
            ->assertViewHas('totalTestimonials', 2)
            ->assertSeeInOrder(['Published posts', '3', 'Published events', '4', 'Published testimonials', '2'])
            ->assertDontSee(['Last 30 days', '12%', 'Increased by', 'Published Insights']);
    }

    #[Test]
    public function withoutAPublishedQuoteTheDashboardOpensWithoutInspiration(): void
    {
        $this->authenticateAsSuperAdmin();
        // Only quotes that are not published or not for the backend (it looped until the memory ran out).
        Quote::factory()->create(['is_published' => 0, 'show_where' => 'backend']);
        Quote::factory()->create(['is_published' => 1, 'show_where' => 'frontend']);

        $this->get(route('dashboard.index'))->assertOk()->assertDontSee(['Inspiration', 'Latest insights'])->assertSee(['Idee da sviluppare', 'Nuova idea']);
        $this->assertNull(app(QuoteService::class)->getQuoteOfTheDay('backend'));
    }

    #[Test]
    public function whenEveryQuoteWasShownTheyStartAgain(): void
    {
        $this->authenticateAsSuperAdmin();
        $quote = Quote::factory()->create(['is_published' => 1, 'show_where' => 'both', 'description' => 'Muoversi è vivere', 'shown_backend_on' => now()->subDays(3)->startOfDay()]);

        $this->get(route('dashboard.index'))->assertOk()->assertSee(['Inspiration', 'Muoversi è vivere']);
        $this->assertTrue(\Illuminate\Support\Carbon::parse($quote->fresh()->shown_backend_on)->isToday());
    }
}
