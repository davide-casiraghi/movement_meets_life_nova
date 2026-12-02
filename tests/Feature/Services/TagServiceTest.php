<?php

namespace Tests\Feature\Services;

use App\Http\Requests\TagStoreRequest;
use App\Models\Tag;
use App\Models\User;
use App\Services\TagService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class TagServiceTest extends TestCase
{
    use WithFaker;
    use RefreshDatabase; // empty the test DB

    private TagService $tagService;

    private User $user1;
    private Tag $tag1;
    private Tag $tag2;
    private Tag $tag3;

    /**
     * Populate test DB with dummy data.
     */
    public function setUp(): void
    {
        parent::setUp();


        // Seeders - /database/seeds
        $this->seed();

        $this->tagService = $this->app->make('App\Services\TagService');

        $this->user1 = User::factory()->create([
            'email' => 'admin@gmail.com',
        ]);

        $this->tag1 = Tag::factory()->create();
        $this->tag2 = Tag::factory()->create();
        $this->tag3 = Tag::factory()->create();
    }

    #[Test]
    public function itShouldCreateATag()
    {
        $request = new TagStoreRequest();
        $data = [
            'tag' => 'test tag',
        ];
        $request->merge($data);

        $tag = $this->tagService->createTag($request);

        $this->assertDatabaseHas('tags', ['id' => $tag->id]);
    }

    #[Test]
    public function itShouldUpdateATag()
    {
        $request = new TagStoreRequest();

        $data = [
            'tag' => 'test tag updated',
            'tag_it' => 'tag di prova aggiornato',
        ];
        $request->merge($data);

        $this->tagService->updatetag($request, $this->tag1->id);

        $this->assertDatabaseHas('tags', [
            'id' => $this->tag1->id,
            'tag->en' => 'test tag updated',
            'tag->it' => 'tag di prova aggiornato',
        ]);
    }

    #[Test]
    public function itShouldReturnATagById()
    {
        $tag = $this->tagService->getById($this->tag1->id);

        $this->assertEquals($this->tag1->id, $tag->id);
    }

    #[Test]
    public function itShouldReturnATagBySlug()
    {
        $tag = $this->tagService->getBySlug($this->tag1->slug);

        $this->assertEquals($this->tag1->slug, $tag->slug);
    }

    #[Test]
    public function itShouldReturnAllTags()
    {
        $tags = $this->tagService->getTags(20);
        $this->assertCount(3, $tags);
    }

    #[Test]
    public function itShouldDeleteATag()
    {
        $this->tagService->deletetag($this->tag1->id);
        $this->assertDatabaseMissing('tags', ['id' => $this->tag1->id]);
    }
}
