<?php

namespace Tests;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // An Italian visitor: the test requests would otherwise send "Accept-Language: en"
        // and the website would redirect them to "/en", whose routes the tests don't register
        // (the routes of the default locale are registered, without prefix: phpunit.xml).
        $this->withHeader('Accept-Language', 'it');
    }

    /**
     * Create user and authenticate
     */
    public function authenticateAsUser()
    {
        $user = User::factory()->create();
        $this->actingAs($user);
    }

    /**
     * Create admin and authenticate
     *
     * @return User
     */
    public function authenticateAsAdmin(): User
    {
        $user = User::factory()->create();
        $userProfile = UserProfile::factory()->create(['user_id' => $user->id]);

        $user->assignRole('Admin');

        $this->actingAs($user)->assertAuthenticated();

        return $user;
    }

    /**
     * Create super admin and authenticate
     *
     * @return User
     */
    public function authenticateAsSuperAdmin(): User
    {
        $user = User::factory()->create();
        $userProfile = UserProfile::factory()->create(['user_id' => $user->id]);

        $user->assignRole('Super Admin');

        $this->actingAs($user);

        return $user;
    }
}
