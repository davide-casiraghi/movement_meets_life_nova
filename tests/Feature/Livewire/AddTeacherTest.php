<?php

namespace Tests\Feature\Livewire;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Livewire\Livewire;
use Tests\TestCase;
use App\Http\Livewire\AddTeacher;
use PHPUnit\Framework\Attributes\Test;

class AddTeacherTest extends TestCase
{
    use WithFaker;
    use RefreshDatabase; // empty the test DB

    /**
     * Populate test DB with dummy data.
     */
    public function setUp(): void
    {
        parent::setUp();


        // Seeders - /database/seeds
        $this->seed();
    }

    #[Test]
    public function itShouldShowTheAddTeacherModal()
    {
        $teachers = [];
        $selected = [];

        // The title of the modal is in the language of the page.
        Livewire::test(AddTeacher::class, [$teachers, $selected])
            ->assertDontSee(__('teacher.create_new_teacher'))
            ->set('showModal', true)
            ->assertSee(__('teacher.create_new_teacher'));
    }

    #[Test]
    public function itShouldStoreTheNewTeacherOnDb()
    {
        $user = $this->authenticateAsSuperAdmin();

        $teachers = [];
        $selected = [];

        Livewire::test(AddTeacher::class, [$teachers, $selected])
        ->set('newTeacher.name', 'test name')
        ->set('newTeacher.surname', 'test surname')
        ->set('newTeacher.country_id', '1')
        ->set('newTeacher.bio', 'test bio')
        ->set('newTeacher.year_starting_practice', '2002')
        ->set('newTeacher.year_starting_teach', '2005')
        ->set('newTeacher.significant_teachers', 'test significant teachers')
        ->set('newTeacher.website', 'http://www.test.com')
        ->set('newTeacher.facebook', 'http://www.facebook.com/teacher_name')
        ->call('saveTeacher');

        //dd(Teacher::all());

        $this->assertTrue(Teacher::where('name', 'test name')->exists());
    }

    #[Test]
    public function eventCreatePageShouldContainAddTeacherComponent()
    {
        $user = $this->authenticateAsSuperAdmin();

        $this->get('/events/create')->assertSeeLivewire('add-teacher');
    }

    #[Test]
    public function teacherNameShouldBeRequired()
    {
        $user = $this->authenticateAsSuperAdmin();

        $teachers = [];
        $selected = [];
        Livewire::test(AddTeacher::class, [$teachers, $selected])
            ->set('newTeacher.name', '')
            ->set('newTeacher.surname', 'test surname')
            ->set('newTeacher.country_id', '1')
            ->set('newTeacher.bio', 'test bio')
            ->set('newTeacher.year_starting_practice', '2002')
            ->set('newTeacher.year_starting_teach', '2005')
            ->set('newTeacher.significant_teachers', 'test significant teachers')
            ->set('newTeacher.website', 'http://www.test.com')
            ->set('newTeacher.facebook', 'http://www.facebook.com/teacher_name')
            ->call('saveTeacher')
            ->assertHasErrors(['newTeacher.name' => 'required']);
    }
}
