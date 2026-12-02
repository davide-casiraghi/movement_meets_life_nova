<?php

namespace Tests\Feature\Controllers;

use App\Models\Insight;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Symfony\Component\Finder\Exception\AccessDeniedException;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class InsightControllerTest extends TestCase
{
    use WithFaker;
    use RefreshDatabase; // empty the test DB

    private Insight $insight1;

    /**
     * Populate test DB with dummy data.
     */
    public function setUp(): void
    {
        parent::setUp();


        // Seeders - /database/seeds
        $this->seed();

        $this->insight1 = Insight::factory()->create();
    }

    #[Test]
    public function itShouldDisplayTheInsightsIndexViewToSuperAdmin()
    {
        $user = $this->authenticateAsSuperAdmin();

        $response = $this->get('insights');

        $response->assertStatus(200);
        $response->assertViewIs('insights.index');
    }

    #[Test]
    public function itShouldDisplayTheInsightsIndexViewToAdminWithInsightIndexPermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('insights.view');

        $response = $this->get('insights');

        $response->assertStatus(200);
        $response->assertViewIs('insights.index');
    }

    #[Test]
    public function itShouldBlockTheAdminAccessingTheIndexViewWithoutInsightIndexPermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->get('insights');
        $response->assertStatus(500);
    }

    #[Test]
    public function itShouldRedirectTheGuestUserAccessingTheInsightsIndexPageToLoginPage()
    {
        $response = $this->get('insights');
        $response->assertRedirect('/login');
    }

    #[Test]
    public function itShouldBlockTheAdminAccessingTheInsightCreatePageWithoutInsightCreatePermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->get("/insights/create");
        $response->assertStatus(500);
    }

    #[Test]
    public function itShouldDisplayTheInsightsCreateViewToAdminWithInsightCreatePermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('insights.create');

        $response = $this->get("/insights/create");

        $response->assertViewIs('insights.create');
    }

    #[Test]
    public function itShouldRedirectTheGuestUserAccessingTheInsightsCreatePageToLoginPage()
    {
        $response = $this->get('/insights/create');
        $response->assertRedirect('/login');
    }

    #[Test]
    public function itShouldShowTheInsightsCreateViewToTheSuperAdmin()
    {
        $user = $this->authenticateAsSuperAdmin();
        $response = $this->get("/insights/create");

        $response->assertStatus(200);
        $response->assertViewIs('insights.create');
    }

    #[Test]
    public function itShouldAllowASuperAdminToStoreAValidInsight()
    {
        $superAdmin = $this->authenticateAsSuperAdmin();

        $parameters = [
            'title' => 'test title',
            'body' => 'test body',
        ];
        $response = $this->post('/insights', $parameters);

        $response->assertRedirect('/insights');
        $this->assertDatabaseHas('insights', [
            'slug' => 'test-title',
        ]);
    }

    #[Test]
    public function itShouldNotAllowASuperAdminToStoreAnInvalidInsight()
    {
        $superAdmin = $this->authenticateAsSuperAdmin();

        $parameters = [];
        $response = $this->post('/insights', $parameters);

        $response->assertSessionHasErrors();
    }

    #[Test]
    public function itShouldBlockTheAdminAccessingTheInsightEditPageWithoutInsightEditPermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->get("/insights/{$this->insight1->slug}/edit");
        $response->assertStatus(500);
    }

    #[Test]
    public function itShouldDisplayTheInsightEditViewToAdminWithInsightEditPermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('insights.edit');

        $response = $this->get("/insights/{$this->insight1->slug}/edit");

        $response->assertStatus(200);
        $response->assertViewIs('insights.edit');
    }

    #[Test]
    public function itShouldRedirectTheGuestUserAccessingTheInsightsEditPageToLoginPage()
    {
        $response = $this->get("/insights/{$this->insight1->slug}/edit");
        $response->assertRedirect('/login');
    }

    #[Test]
    public function itShouldShowTheInsightsEditViewToTheSuperAdmin()
    {
        $user = $this->authenticateAsSuperAdmin();
        $response = $this->get("/insights/{$this->insight1->slug}/edit");

        $response->assertStatus(200);
        $response->assertViewIs('insights.edit');
    }

    #[Test]
    public function itShouldAllowASuperAdminToUpdateAValidInsight()
    {
        $this->authenticateAsSuperAdmin();

        $parameters = [
            'title' => 'test title updated',
            'body' => 'test body',
        ];
        $response = $this->put("/insights/{$this->insight1->slug}", $parameters);

        $this->assertDatabaseHas('insights', [
            'slug' => 'test-title-updated',
        ]);
        $response->assertRedirect('/insights');
    }

    #[Test]
    public function itShouldAllowSuperAdminToDeleteInsights()
    {
        $this->authenticateAsSuperAdmin();
        $response = $this->delete("/insights/{$this->insight1->slug}");

        $response->assertStatus(302);
        $response->assertRedirect('/insights');
        $this->assertModelMissing($this->insight1);
    }

    #[Test]
    public function itShouldAllowTheAdminToDeleteAnInsightWithInsightDeletePermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('insights.delete');

        $response = $this->delete("/insights/{$this->insight1->slug}");

        $response->assertStatus(302);
        $response->assertRedirect('/insights');
        $this->assertNull($this->insight1->fresh());
    }

    #[Test]
    public function itShouldNotAllowTheAdminToDeleteAnInsightWithoutInsightDeletePermission()
    {
        $user = $this->authenticateAsAdmin();

        $this->withoutExceptionHandling();
        $this->expectException(AccessDeniedException::class);

        $response = $this->delete("/insights/{$this->insight1->slug}");
        $response->assertRedirect('/insights');
        $response->assertStatus(500);
    }

    /** ------------------------------------------------------------------------------------- */
    #[Test]
    public function itShouldDisplayTheInsightShowViewToSuperAdmin()
    {
        $user = $this->authenticateAsSuperAdmin();

        $response = $this->get("/insights/{$this->insight1->slug}");

        $response->assertStatus(200);
        $response->assertViewIs('insights.show');
    }

    #[Test]
    public function itShouldDisplayTheInsightShowViewToAdminWithInsightViewPermission()
    {
        $user = $this->authenticateAsAdmin();
        $user->givePermissionTo('insights.view');

        $response = $this->get("/insights/{$this->insight1->slug}");

        $response->assertStatus(200);
        $response->assertViewIs('insights.show');
    }

    #[Test]
    public function itShouldDisplayTheInsightShowViewToAdminWithoutInsightViewPermission()
    {
        // The insights are public pages of the website.
        $this->authenticateAsAdmin();

        $response = $this->get("/insights/{$this->insight1->slug}");

        $response->assertStatus(200);
        $response->assertViewIs('insights.show');
    }

    #[Test]
    public function itShouldDisplayTheInsightShowViewToGuestUser()
    {
        $response = $this->get("/insights/{$this->insight1->slug}");

        $response->assertStatus(200);
        $response->assertViewIs('insights.show');
    }
}
