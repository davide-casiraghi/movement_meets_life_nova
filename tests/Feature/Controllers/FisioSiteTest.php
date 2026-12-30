<?php

namespace Tests\Feature\Controllers;

use App\Mail\FisioContactAutoResponse;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Service;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\Gestionale\OnlineBooking;
use App\Support\SitemapBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The two websites of the app: movementmeetslife.com and iltuofisio.it (FISIO_DOMAIN in phpunit.xml). */
class FisioSiteTest extends TestCase
{
    use RefreshDatabase;

    private const FISIO = 'http://iltuofisio.test';

    /** Always the whole address: a relative one goes to the domain of the previous request of the test. */
    private const MML = 'http://localhost';

    private Post $moved;

    private Post $kept;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        UserProfile::factory()->create(['user_id' => User::factory()->create(['id' => 1])->id]);
        $blog = PostCategory::where('name', 'like', '%Blog%')->firstOrFail();

        $this->moved = Post::factory()->create([
            'category_id' => $blog->id,
            'site' => 'fisio',
            'title' => ['en' => 'Frozen shoulder', 'it' => 'Spalla congelata'],
        ])->setStatus('published');
        $this->kept = Post::factory()->create([
            'category_id' => $blog->id,
            'site' => 'mml',
            'title' => ['en' => 'Running', 'it' => 'La corsa'],
        ])->setStatus('published');
    }

    private function launch(): void
    {
        config(['sites.fisio.launched' => true]);
    }

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return collect(['/', '/servizi', '/fisioterapia-a-domicilio', '/prezzi-e-domande', '/chi-sono', '/articoli', '/articoli/spalla-congelata', '/contatti', '/prenota', '/privacy'])
            ->mapWithKeys(fn ($path) => [$path => [$path]])->all();
    }

    #[Test]
    #[DataProvider('pages')]
    public function everyPageOfTheFisioSiteIsShownAndNotIndexedUntilTheLaunch(string $path): void
    {
        $this->get(self::FISIO.$path)->assertOk()->assertSee('Il tuo fisio')->assertSee('noindex', false)
            ->assertDontSee('fisio.nav')->assertDontSee('static_pages.');

        $this->launch();
        $this->get(self::FISIO.$path)->assertOk()->assertDontSee('noindex', false);
    }

    #[Test]
    public function thePagesOfTheOtherSiteAndTheGestionaleDoNotExistOnTheFisioDomain(): void
    {
        foreach (['/contact-improvisation', '/su-di-me', '/posts/spalla-congelata', '/login', '/gestionale', '/dashboard'] as $path) {
            $this->get(self::FISIO.$path)->assertNotFound();
        }
        $this->get(self::MML.'/servizi')->assertNotFound();
        $this->get(self::MML.'/login')->assertOk();
    }

    #[Test]
    public function beforeTheLaunchMovementMeetsLifeDoesNotChange(): void
    {
        $this->get(self::MML.'/posts/spalla-congelata')->assertOk();
        $this->get(route('staticPages.physiotherapy'))->assertOk();
        $this->get(route('posts.blog'))->assertSee('Spalla congelata')->assertSee('La corsa');
        $this->get(self::MML.'/')->assertSee(route('staticPages.physiotherapy'), false)->assertDontSee('iltuofisio.test');
        $this->assertStringContainsString('/it/posts/spalla-congelata', app(SitemapBuilder::class)->refresh());
    }

    #[Test]
    public function afterTheLaunchThePhysiotherapyPagesMoveWithA301(): void
    {
        $this->launch();

        $this->get(self::MML.'/posts/spalla-congelata')->assertStatus(301)->assertRedirect(self::FISIO.'/it/articoli/spalla-congelata');
        // The slug of another language goes straight to the new address, without a second redirect.
        $this->get(self::MML.'/posts/frozen-shoulder')->assertStatus(301)->assertRedirect(self::FISIO.'/it/articoli/spalla-congelata');
        $this->get(route('staticPages.physiotherapy'))->assertStatus(301)->assertRedirect(self::FISIO.'/it');

        $this->get(self::MML.'/posts/la-corsa')->assertOk();
        $this->get(route('posts.blog'))->assertDontSee('Spalla congelata')->assertSee('La corsa');
    }

    #[Test]
    public function afterTheLaunchEachArticleIsInOneSitemapOnly(): void
    {
        $this->launch();
        $builder = app(SitemapBuilder::class);
        $mml = $builder->refresh();
        $fisio = $builder->refreshFisio();

        $this->assertStringNotContainsString('spalla-congelata', $mml);
        $this->assertStringNotContainsString('fisioterapia-a-torino', $mml);
        $this->assertStringContainsString('/it/posts/la-corsa', $mml);
        $this->assertStringContainsString(self::FISIO.'/it/articoli/spalla-congelata', $fisio);
        $this->assertStringContainsString(self::FISIO.'/en/articles/frozen-shoulder', $fisio);
        $this->assertStringNotContainsString('la-corsa', $fisio);

        $this->assertSame($fisio, $this->get(self::FISIO.'/sitemap.xml')->assertOk()->getContent());
        $this->assertSame($mml, $this->get(self::MML.'/sitemap.xml')->assertOk()->getContent());
    }

    #[Test]
    public function theFisioSiteShowsOnlyItsPublishedArticles(): void
    {
        $this->get(self::FISIO.'/articoli')->assertSee('Spalla congelata')->assertDontSee('La corsa');
        $this->get(self::FISIO.'/articoli/la-corsa')->assertNotFound();
        $this->moved->setStatus('unpublished');
        $this->get(self::FISIO.'/articoli/spalla-congelata')->assertNotFound();
    }

    #[Test]
    public function theArticleHasItsOwnCanonicalAndLanguages(): void
    {
        $this->get(self::FISIO.'/articoli/spalla-congelata')
            ->assertSee('<link rel="canonical" href="'.self::FISIO.'/it/articoli/spalla-congelata">', false)
            ->assertSee('hreflang="en" href="'.self::FISIO.'/en/articles/frozen-shoulder"', false);
    }

    #[Test]
    public function theLinkToTheBlogComesBackWithTheSecondArticle(): void
    {
        $this->launch();
        $blog = '"'.route('posts.blog').'"';
        $this->get(self::MML.'/contact-improvisation')->assertDontSee($blog, false);

        Post::factory()->create(['category_id' => $this->kept->category_id, 'site' => 'mml', 'title' => ['en' => 'Two', 'it' => 'Due']])->setStatus('published');
        $this->get(self::MML.'/contact-improvisation')->assertSee($blog, false);
    }

    #[Test]
    public function eachSiteOffersItsServicesInTheOnlineBooking(): void
    {
        foreach (['fisio' => 'Seduta di fisioterapia', 'mml' => 'Bodywork Ilan Lev', 'both' => 'Massaggio'] as $site => $name) {
            Service::factory()->create(['name' => $name, 'price' => 0, 'duration_minutes' => 30, 'booking_site' => $site]);
        }
        $options = function (string $url): array {
            $this->get($url)->assertOk();

            return array_values(OnlineBooking::serviceOptions());
        };

        $this->assertEqualsCanonicalizing(['Seduta di fisioterapia - 30 min', 'Massaggio - 30 min'], $options(self::FISIO.'/prenota'));
        $this->assertCount(3, $options(self::MML.'/prenota-un-trattamento'));

        $this->launch();
        $this->assertEqualsCanonicalizing(['Bodywork Ilan Lev - 30 min', 'Massaggio - 30 min'], $options(self::MML.'/prenota-un-trattamento'));
    }

    #[Test]
    public function theContactFormWritesToDavideAndAnswersInItalian(): void
    {
        Mail::fake();
        Notification::fake();
        config(['honeypot.enabled' => false]);

        $this->from(self::FISIO.'/contatti')->post(self::FISIO.'/contact', [
            'name' => 'Anna', 'surname' => 'Rossi', 'email' => 'anna@example.com', 'message' => 'Buongiorno',
        ])->assertRedirect(self::FISIO.'/contatti')->assertSessionHas('success', __('fisio.contact.sent', [], 'it'));

        Mail::assertSent(FisioContactAutoResponse::class, fn ($mail) => $mail->hasTo('anna@example.com') && str_contains($mail->render(), 'Ciao Anna,'));
        Notification::assertSentTo(User::find(1), \App\Notifications\ContactMeMailNotification::class);
    }

    #[Test]
    public function theSiteOfAnArticleIsChosenInTheBackend(): void
    {
        $this->authenticateAsSuperAdmin();
        $data = ['title' => 'New', 'intro_text' => 'Intro', 'body' => 'Body', 'category_id' => $this->kept->category_id];

        $this->post('/posts', $data)->assertSessionHasErrors('site');
        $this->post('/posts', $data + ['site' => 'altro'])->assertSessionHasErrors('site');
        $this->post('/posts', $data + ['site' => 'fisio'])->assertRedirect(self::MML.'/posts');

        $this->assertSame('fisio', Post::latest('id')->first()->site);
        $this->get(self::MML.'/posts?site=mml')->assertSee('La corsa')->assertDontSee('Spalla congelata');
        $edit = $this->get(self::MML."/posts/{$this->moved->id}/edit")->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/value="fisio"\s+selected/', $edit);
    }
}
