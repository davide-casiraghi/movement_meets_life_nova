<?php

namespace Tests\Unit\Commands;

use App\Console\Commands\GenerateSitemap;
use App\Models\Event;
use App\Models\EventRepetition;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GenerateSitemapTest extends TestCase
{
    use RefreshDatabase;

    private string $publicPath;

    protected function setUp(): void
    {
        parent::setUp();

        // The sitemap is written to a temporary public folder, never to the real public/sitemap.xml.
        $this->publicPath = sys_get_temp_dir().'/sitemap-test-'.uniqid();
        File::ensureDirectoryExists($this->publicPath);
        $this->app->usePublicPath($this->publicPath);

        $this->seed();
        User::factory()->create();

        // "Blog" and "Uncategorized" come from the seeder.
        $blog = PostCategory::where('name', 'like', '%Blog%')->firstOrFail();
        $other = PostCategory::where('name', 'like', '%Uncategorized%')->firstOrFail();

        Post::factory()->create([
            'category_id' => $blog->id,
            'title' => ['en' => 'Frozen shoulder', 'it' => 'Spalla congelata'],
        ])->setStatus('published');
        Post::factory()->create(['category_id' => $blog->id, 'title' => ['en' => 'Draft post']]);
        Post::factory()->create(['category_id' => $other->id, 'title' => ['en' => 'Not in the blog']])->setStatus('published');

        Venue::factory()->count(3)->create();
        $event = Event::factory()->create(['title' => 'Event Title With Spaces', 'is_published' => true]);
        EventRepetition::factory()->create(['event_id' => $event->id]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->publicPath);

        parent::tearDown();
    }

    private function sitemap(): string
    {
        $this->artisan(GenerateSitemap::class)->assertExitCode(0);

        return File::get($this->publicPath.'/sitemap.xml');
    }

    #[Test]
    public function itShouldWriteTheSitemap(): void
    {
        $this->assertStringStartsWith('<?xml', $this->sitemap());
    }

    #[Test]
    public function itShouldContainTheTranslatedPagesWithTheirAlternates(): void
    {
        $content = $this->sitemap();

        $this->assertStringContainsString('/it/su-di-me', $content);
        $this->assertStringContainsString('/en/about-me', $content);
        $this->assertStringContainsString('/it/prenota-un-trattamento', $content);
        $this->assertStringContainsString('hreflang="en"', $content);
    }

    #[Test]
    public function itShouldContainOnlyThePublishedPostsOfTheBlogWithTheirTranslatedSlugs(): void
    {
        $content = $this->sitemap();

        $this->assertStringContainsString('/it/posts/spalla-congelata', $content);
        $this->assertStringContainsString('/en/posts/frozen-shoulder', $content);
        $this->assertStringNotContainsString('draft-post', $content);
        $this->assertStringNotContainsString('not-in-the-blog', $content);
    }

    #[Test]
    public function itShouldContainTheNextEvents(): void
    {
        $content = $this->sitemap();

        $this->assertStringContainsString('/it/classi/event-title-with-spaces', $content);
        $this->assertStringContainsString('/en/classes/event-title-with-spaces', $content);
    }
}
