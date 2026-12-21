<?php

namespace Tests\Feature\Livewire;

use App\Http\Livewire\DashboardIdeas;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** "Idee da sviluppare" on the dashboard of the website backend. */
class DashboardIdeasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    #[Test]
    public function ideasAreWrittenReadChangedAndDeleted(): void
    {
        $user = $this->authenticateAsSuperAdmin();

        $page = Livewire::test(DashboardIdeas::class)
            ->assertSee(['Idee da sviluppare', 'Nuova idea', 'Nessuna idea per ora.'])
            ->call('create')->assertSet('showForm', true)->assertDispatched('idea-form-opened', body: '')
            ->call('save')->assertHasErrors(['title' => 'required'])
            ->set('title', '  Corso per la schiena ')
            // The HTML of the editor: formatting and highlighter kept, scripts and handlers not.
            ->set('body', '<h2>Quando</h2><p>Quattro <strong>incontri</strong>, <span style="background-color: #fde047;">il sabato</span>.<script>alert(1)</script></p><p onclick="x()">Mattina</p>')
            ->call('save')->assertHasNoErrors()->assertSet('showForm', false)
            // The list has only the titles.
            ->assertSee('Corso per la schiena')->assertDontSee('Quattro');

        $idea = Idea::sole();
        $this->assertSame(['Corso per la schiena', $user->id], [$idea->title, $idea->user_id]);
        $this->assertSame('<h2>Quando</h2><p>Quattro <strong>incontri</strong>, <span style="background-color: #fde047">il sabato</span>.</p><p>Mattina</p>', $idea->body);

        // Clicked: shown (formatted), with "Modifica"; the editor gets the text.
        $page->call('show', $idea->id)->assertSet('showIdea', true)->assertSeeHtml('<strong>incontri</strong>')
            ->call('edit', $idea->id)->assertSet('showIdea', false)->assertSet('showForm', true)->assertSet('title', 'Corso per la schiena')
            ->assertDispatched('idea-form-opened', body: $idea->body)
            ->set('title', 'Corso per la schiena (primavera)')->set('body', '')
            ->call('save');
        $this->assertSame(['Corso per la schiena (primavera)', null], [$idea->fresh()->title, $idea->fresh()->body]);
        $this->assertSame(1, Idea::count());

        // The newest first.
        $this->travel(1)->minutes();
        Idea::create(['title' => 'Video sugli esercizi']);
        $page->call('$refresh')->assertSeeInOrder(['Video sugli esercizi', 'Corso per la schiena (primavera)']);

        $page->call('confirmDelete', $idea->id)->assertSet('confirmingDelete', true)
            ->call('delete')->assertSet('confirmingDelete', false);
        $this->assertSame(['Video sugli esercizi'], Idea::pluck('title')->all());
    }

    #[Test]
    public function theIdeasWrittenBeforeTheEditorKeepTheirLines(): void
    {
        $this->authenticateAsSuperAdmin();
        $idea = Idea::create(['title' => 'Vecchia', 'body' => "Prima riga\nSeconda <riga>"]);

        $this->assertSame("Prima riga<br>\nSeconda &lt;riga&gt;", $idea->bodyHtml());
        Livewire::test(DashboardIdeas::class)->call('edit', $idea->id)->assertDispatched('idea-form-opened', body: "Prima riga<br>\nSeconda &lt;riga&gt;");

        // An empty editor leaves no text.
        Livewire::test(DashboardIdeas::class)->call('edit', $idea->id)->set('body', '<p><br></p>')->call('save');
        $this->assertNull($idea->fresh()->body);
    }

    #[Test]
    public function onlyTheRolesOfTheBackendSeeTheIdeas(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(DashboardIdeas::class)->assertForbidden();
    }
}
