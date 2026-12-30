<?php

namespace Tests\Feature\Controllers;

use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class PostControllerTest extends TestCase
{
    use WithFaker;
    use RefreshDatabase; // empty the test DB

    private Post $post1;
    private Post $post2;
    private Post $post3;

    /**
     * Populate test DB with dummy data.
     */
    public function setUp(): void
    {
        parent::setUp();


        // Seeders - /database/seeds
        $this->seed();

        $this->user1 = User::factory()->create(['email' => 'admin@gmail.com']);
        $userProfile = UserProfile::factory()->create(['user_id' => $this->user1->id]);

        $this->postCategory1 = PostCategory::factory()->create();

        $this->post1 = Post::factory()->create(['category_id' => 1, 'user_id' => 1])->setStatus('published');
        //$this->post2 = Post::factory()->create(['category_id' => 1, 'user_id' => 1])->setStatus('published');
        //$this->post3 = Post::factory()->create(['category_id' => 1, 'user_id' => 1])->setStatus('published');
    }

    #[Test]
    public function itShouldRedirectTheGuestUserAccessingThePostsIndexPageToLoginPage()
    {
        $response = $this->get('posts');
        $response->assertRedirect('/login');
    }

    #[Test]
    public function itShouldDisplayThePostsIndexViewToSuperAdmin()
    {
        $user = $this->authenticateAsSuperAdmin();

        $response = $this->get('posts');

        $response->assertStatus(200);
        $response->assertViewIs('posts.index');
    }

    #[Test]
    public function itShouldBlockTheAdminAccessingTheIndexViewWithoutPostIndexPermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->get('posts');
        $response->assertStatus(500);
    }

    #[Test]
    public function itShouldDisplayThePostsIndexViewToAdminWithPostIndexPermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('posts.view');

        $response = $this->get('posts');

        $response->assertStatus(200);
        $response->assertViewIs('posts.index');
    }

    #[Test]
    public function itShouldDisplayThePostsShowViewToGuestUser()
    {
        $response = $this->get("/posts/{$this->post1->slug}");

        $response->assertStatus(200);
        $response->assertViewIs('posts.show');
    }

    #[Test]
    public function itShouldGenerateATranslatedSlugForEachLanguageOfTheTitle()
    {
        $post = Post::factory()->create([
            'title' => ['en' => 'Frozen shoulder', 'it' => 'Spalla congelata'],
            'category_id' => 1,
            'user_id' => 1,
        ]);

        $this->assertEquals('frozen-shoulder', $post->getTranslation('slug', 'en'));
        $this->assertEquals('spalla-congelata', $post->getTranslation('slug', 'it'));
    }

    #[Test]
    public function itShouldDisplayThePostFromItsSlugInTheCurrentLanguage()
    {
        Post::factory()->create([
            'title' => ['en' => 'Frozen shoulder', 'it' => 'Spalla congelata'],
            'category_id' => 1,
            'user_id' => 1,
        ])->setStatus('published');

        $response = $this->get('/posts/spalla-congelata');

        $response->assertStatus(200);
        $response->assertViewIs('posts.show');
    }

    #[Test]
    public function itShouldPermanentlyRedirectTheOldAddressToTheTranslatedSlug()
    {
        $post = Post::factory()->create([
            'title' => ['en' => 'Frozen shoulder', 'it' => 'Spalla congelata'],
            'category_id' => 1,
            'user_id' => 1,
        ]);
        $post->legacy_slug = 'frozen-shoulder-what-it-is';
        $post->saveQuietly();

        $response = $this->get('/posts/frozen-shoulder-what-it-is');

        $response->assertStatus(301);
        $response->assertRedirect(route('posts.show', 'spalla-congelata'));
    }

    #[Test]
    public function itShouldPermanentlyRedirectTheSlugOfAnotherLanguageToTheTranslatedSlug()
    {
        Post::factory()->create([
            'title' => ['en' => 'Frozen shoulder', 'it' => 'Spalla congelata'],
            'category_id' => 1,
            'user_id' => 1,
        ]);

        $response = $this->get('/posts/frozen-shoulder');

        $response->assertStatus(301);
        $response->assertRedirect(route('posts.show', 'spalla-congelata'));
    }

    #[Test]
    public function itShouldDisplayAPostNotTranslatedInTheCurrentLanguageWithoutRedirecting()
    {
        Post::factory()->create([
            'title' => ['en' => 'Only in English'],
            'category_id' => 1,
            'user_id' => 1,
        ])->setStatus('published');

        $response = $this->get('/posts/only-in-english');

        $response->assertStatus(200);
        $response->assertViewIs('posts.show');
    }

    #[Test]
    public function itShouldRedirectTheGuestUserAccessingThePostsCreatePageToLoginPage()
    {
        $response = $this->get('/posts/create');
        $response->assertRedirect('/login');
    }

    #[Test]
    public function itShouldShowThePostsCreateViewToTheSuperAdmin()
    {
        $user = $this->authenticateAsSuperAdmin();
        $response = $this->get("/posts/create");

        $response->assertStatus(200);
        $response->assertViewIs('posts.create');
    }

    #[Test]
    public function itShouldBlockTheAdminAccessingThePostCreatePageWithoutPostCreatePermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->get("/posts/create");
        $response->assertStatus(500);
    }

    #[Test]
    public function itShouldDisplayThePostsCreateViewToAdminWithPostCreatePermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('posts.create');

        $response = $this->get("/posts/create");

        $response->assertStatus(200);
        $response->assertViewIs('posts.create');
    }

    #[Test]
    public function itShouldRedirectTheGuestUserAccessingThePostsEditPageToLoginPage()
    {
        $response = $this->get("/posts/{$this->post1->id}/edit");
        $response->assertRedirect('/login');
    }

    #[Test]
    public function itShouldShowThePostsEditViewToTheSuperAdmin()
    {
        $user = $this->authenticateAsSuperAdmin();
        $response = $this->get("/posts/{$this->post1->id}/edit");

        $response->assertStatus(200);
        $response->assertViewIs('posts.edit');
    }

    #[Test]
    public function itShouldBlockTheAdminAccessingThePostEditPageWithoutPostEditPermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->get("/posts/{$this->post1->id}/edit");
        $response->assertStatus(500);
    }

    #[Test]
    public function itShouldDisplayThePostEditViewToAdminWithPostEditPermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('posts.edit');

        $response = $this->get("/posts/{$this->post1->id}/edit");

        $response->assertStatus(200);
        $response->assertViewIs('posts.edit');
    }

    #[Test]
    public function itShouldAllowSuperAdminToDeletePosts()
    {
        $this->authenticateAsSuperAdmin();
        $response = $this->delete("/posts/{$this->post1->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/posts');
        $this->assertModelMissing($this->post1);
    }

    #[Test]
    public function itShouldNotAllowTheAdminToDeleteAPostWithoutPostDeletePermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->delete("/posts/{$this->post1->id}");
        $response->assertRedirect('/posts');
        $response->assertStatus(500);
    }

    #[Test]
    public function itShouldAllowTheAdminToDeleteAPostWithPostDeletePermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('posts.delete');

        $response = $this->delete("/posts/{$this->post1->id}");

        $response->assertStatus(302);
        $response->assertRedirect('/posts');
        $this->assertNull($this->post1->fresh());
    }

    #[Test]
    public function itShouldAllowASuperAdminToStoreAValidPost()
    {
        $superAdmin = $this->authenticateAsSuperAdmin();

        $parameters = [
            'title' => 'test title',
            'title_it' => 'titolo di prova',
            'intro_text' => 'test intro text',
            'body' => 'test body',
            'category_id' => 1,
            'site' => 'mml',
            'user_id' => 1,
        ];
        $response = $this->post('/posts', $parameters);

        $response->assertRedirect('/posts');
        // Admin form: the main title is English, the tab the Italian one; each has its slug.
        $this->assertDatabaseHas('posts', [
            'slug->en' => 'test-title',
            'slug->it' => 'titolo-di-prova',
        ]);
    }

    #[Test]
    public function itShouldNotAllowASuperAdminToStoreAnInvalidPost()
    {
        $superAdmin = $this->authenticateAsSuperAdmin();

        $parameters = [];
        $response = $this->post('/posts', $parameters);

        $response->assertSessionHasErrors();
    }

    #[Test]
    public function itShouldAllowASuperAdminToUpdateAValidPost()
    {
        $this->authenticateAsSuperAdmin();

        $parameters = [
            'title' => 'test title updated',
            'title_it' => 'titolo di prova aggiornato',
            'intro_text' => 'test intro text',
            'body' => 'test body',
            'category_id' => 1,
            'site' => 'mml',
            'user_id' => 1,
        ];
        $response = $this->put("/posts/{$this->post1->id}", $parameters);

        $this->assertDatabaseHas('posts', [
            'id' => $this->post1->id,
            'slug->en' => 'test-title-updated',
            'slug->it' => 'titolo-di-prova-aggiornato',
        ]);
        $response->assertRedirect('/posts');
    }

    #[Test]
    public function itShouldDisplayTheBlogToGuestUser()
    {
        $response = $this->get(route('posts.blog'));

        $response->assertStatus(200);
        $response->assertViewIs('posts.blog');
    }
}
