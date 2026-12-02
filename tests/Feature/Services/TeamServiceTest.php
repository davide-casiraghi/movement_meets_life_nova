<?php

namespace Tests\Feature\Services;

use App\Http\Requests\TeamStoreRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TeamServiceTest extends TestCase
{
    use WithFaker;
    use RefreshDatabase; // empty the test DB

    private TeamService $teamService;

    private User $user1;
    private Role $team1;
    private Role $team2;
    private Role $team3;

    /**
     * Populate test DB with dummy data.
     */
    public function setUp(): void
    {
        parent::setUp();


        // Seeders - /database/seeds
        $this->seed();

        $this->teamService = $this->app->make('App\Services\TeamService');

        $this->user1 = User::factory()->create([
            'email' => 'admin@gmail.com',
        ]);

        $this->team1 = Role::create(['name' => 'first team']);
        $this->team2 = Role::create(['name' => 'second team']);
        $this->team3 = Role::create(['name' => 'third team']);
    }

    #[Test]
    public function itShouldCreateATeam()
    {
        $request = new TeamStoreRequest();
        $data = [
            'name' => 'test name',
        ];
        $request->merge($data);

        $team = $this->teamService->createteam($request);

        $this->assertDatabaseHas('roles', ['name' => $team->name]);
    }

    #[Test]
    public function itShouldUpdateATeam()
    {
        $request = new TeamStoreRequest();

        $data = [
            'name' => 'test name updated',
        ];
        $request->merge($data);

        $this->teamService->updateteam($request, $this->team1->id);

        $this->assertDatabaseHas('roles', ['name' => "test name updated"]);
    }

    #[Test]
    public function itShouldReturnATeamById()
    {
        $team = $this->teamService->getById($this->team1->id);

        $this->assertEquals($this->team1->id, $team->id);
    }

    #[Test]
    public function itShouldReturnAllTeams()
    {
        $teams = $this->teamService->getAll();
        $this->assertCount(7, $teams); // The seeded roles too, and the "Fisioterapista" role of the gestionale (access_logs migration)
    }

    #[Test]
    public function itShouldDeleteATeam()
    {
        $this->teamService->deleteteam($this->team1->id);
        $this->assertDatabaseMissing('roles', ['id' => $this->team1->id]);
    }

    #[Test]
    public function itShouldGetAllAdminRoles()
    {
        $adminRoles = $this->teamService->getAllAdminRoles();
        $this->assertCount(2, $adminRoles); // Admin and Super Admin are seeded
    }

    #[Test]
    public function itShouldGetAllTeamRoles()
    {
        $teamRoles = $this->teamService->getAllTeamRoles();
        $this->assertCount(6, $teamRoles); // All except Admin and Super Admin, "Fisioterapista" included
    }

    #[Test]
    public function itShouldGetAllUserRoles()
    {
        $userRoles = $this->teamService->getAllUserRoles();
        $this->assertCount(9, $userRoles); // All Roles: Admin, Team roles and "Fisioterapista"
    }
}
