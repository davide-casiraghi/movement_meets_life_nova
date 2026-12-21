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
            ->call('create')->assertSet('showForm', true)
            ->call('save')->assertHasErrors(['title' => 'required'])
            ->set('title', '  Corso per la schiena ')
            ->set('body', "Quattro incontri.\nIl sabato mattina.")
            ->call('save')->assertHasNoErrors()->assertSet('showForm', false)
            ->assertSee(['Corso per la schiena', 'Quattro incontri.']);

        $idea = Idea::sole();
        $this->assertSame(['Corso per la schiena', "Quattro incontri.\nIl sabato mattina.", $user->id], [$idea->title, $idea->body, $idea->user_id]);

        // Clicked: shown, with "Modifica".
        $page->call('show', $idea->id)->assertSet('showIdea', true)->assertSee('Il sabato mattina.')
            ->call('edit', $idea->id)->assertSet('showIdea', false)->assertSet('showForm', true)->assertSet('title', 'Corso per la schiena')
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
    public function onlyTheRolesOfTheBackendSeeTheIdeas(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(DashboardIdeas::class)->assertForbidden();
    }
}
