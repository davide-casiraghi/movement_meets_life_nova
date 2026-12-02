<?php

namespace Tests\Feature\Services;

use App\Http\Requests\GlossaryStoreRequest;
use App\Models\Glossary;
use App\Models\GlossaryVariant;
use App\Models\User;
use App\Services\GlossaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\Test;

class GlossaryServiceTest extends TestCase
{
    use WithFaker;
    use RefreshDatabase; // empty the test DB

    private GlossaryService $glossaryService;

    private User $user1;
    private Glossary $glossary1;
    private Glossary $glossary2;
    private Glossary $glossary3;

    private GlossaryVariant $glossaryVariant1;
    private GlossaryVariant $glossaryVariant2;
    private GlossaryVariant $glossaryVariant3;

    /**
     * Populate test DB with dummy data.
     */
    public function setUp(): void
    {
        parent::setUp();


        // Seeders - /database/seeds
        $this->seed();

        $this->glossaryService = $this->app->make('App\Services\GlossaryService');

        $this->user1 = User::factory()->create([
            'email' => 'admin@gmail.com',
        ]);

        $this->glossary1 = Glossary::factory()->create(
            [
                'term' => [
                    'en' => 'kinesphere',
                    'it' => 'kinesfera',
                ],
                'is_published' => true
            ]
        );
        $this->glossary2 = Glossary::factory()->create(['is_published' => true]);
        $this->glossary3 = Glossary::factory()->create(['is_published' => true]);

        $this->glossaryVariant1 = GlossaryVariant::factory()->create([
            'glossary_id' => $this->glossary1->id,
            'term' => [
                'en' => 'kinesphere',
                'it' => 'kinesfera',
            ]
        ]);

        $this->glossaryVariant2 = GlossaryVariant::factory()->create([
             'glossary_id' => $this->glossary1->id,
             'term' => [
                 'en' => 'kinespheres',
                 'it' => 'kinesfere',
             ]
         ]);

    }

    #[Test]
    public function itShouldCreateAGlossary()
    {
        $request = new GlossaryStoreRequest();

        $data = [
            'term' => 'test term name',
            'definition' => 'test term definition',
            'body' => 'test term body',
            'question_type' => 1,
        ];
        $request->merge($data);

        $glossaryTerm = $this->glossaryService->createGlossary($request);

        $this->assertDatabaseHas('glossaries', ['id' => $glossaryTerm->id]);
        $this->assertDatabaseHas('glossary_variants', ['glossary_id' => $glossaryTerm->id]);
    }

    #[Test]
    public function itShouldUpdateAGlossary()
    {
        $request = new GlossaryStoreRequest();

        $data = [
            'term' => 'term updated',
            'term_it' => 'termine aggiornato',
            'definition' => 'test term definition updated',
            'body' => 'test term body updated',
            'question_type' => 1,
        ];
        $request->merge($data);

        $this->glossaryService->updateGlossary($request, $this->glossary1->id);

        // Admin form: the main field is English, the tab the Italian translation.
        $this->assertDatabaseHas('glossaries', [
            'id' => $this->glossary1->id,
            'term->en' => 'term updated',
            'term->it' => 'termine aggiornato',
        ]);
    }

    #[Test]
    public function itShouldReturnGlossaryById()
    {
        $glossary = $this->glossaryService->getById($this->glossary1->id);

        $this->assertEquals($this->glossary1->id, $glossary->id);
    }

    #[Test]
    public function itShouldReturnGlossaryBySlug()
    {
        $glossary = $this->glossaryService->getBySlug($this->glossary1->slug);
        $this->assertEquals($this->glossary1->slug, $glossary->slug);
    }

    #[Test]
    public function itShouldReturnAllGlossariess()
    {
        $glossarys = $this->glossaryService->getGlossaries(20);
        $this->assertCount(3, $glossarys);
    }

    #[Test]
    public function itShouldDeleteAGlossary()
    {
        $this->glossaryService->deleteGlossary($this->glossary1->id);
        $this->assertDatabaseMissing('glossaries', ['id' => $this->glossary1->id]);
    }

    #[Test]
    public function itShouldReturnThatTheTermIsPresent()
    {
        $text = "In velit sapien, viverra at felis molestie, placerat egestas nunc.";
        $term = "sapien";

        $termPresent = $this->glossaryService->variantIsPresent($text, $term);
        $this->assertSame(true, $termPresent);
    }

    #[Test]
    public function itShouldReturnThatTheTermIsNotPresent()
    {
        $text = "In velit sapien, viverra at felis molestie, placerat egestas nunc.";
        $term = "lorem";

        $termPresent = $this->glossaryService->variantIsPresent($text, $term);
        $this->assertSame(false, $termPresent);
    }

    #[Test]
    public function itShouldMarkGlossaryTerms()
    {
        // The terms are marked in the language of the page.
        app()->setLocale('en');
        $text = "In velit kinesphere, viverra at felis molestie, placerat egestas nunc.";
        $this->assertStringContainsString("<a href='/glossaries/", $this->glossaryService->markGlossaryTerms($text));

        app()->setLocale('it');
        $text = "Nella kinesfera, viverra at felis molestie, placerat egestas nunc.";
        $this->assertStringContainsString("<a href='/glossaries/", $this->glossaryService->markGlossaryTerms($text));
    }

    #[Test]
    public function itShouldReplaceGlossaryVariant()
    {
        $text = "In velit kinesphere, viverra at felis molestie, placerat egestas nunc.";
        $count = 1;

        $currentLanguageVariantTerm = 'kinesphere';
        $glossaryTermId = $this->glossary1->id;

        $textWithTermReplaced = $this->glossaryService->replaceGlossaryVariant($currentLanguageVariantTerm, $glossaryTermId, $text, $count);
        $this->assertStringContainsString("<a href='/glossaries/", $textWithTermReplaced);
    }

    #[Test]
    public function itShouldAttachTermDescription()
    {
        $text = "In velit kinesphere, viverra at felis molestie, placerat egestas nunc.";

        $textWithTermDescription = $this->glossaryService->attachTermDescription($this->glossary1, $text);
        $this->assertStringContainsString("kinesphere", $textWithTermDescription);
        $this->assertStringContainsString($this->glossary1->definition, $textWithTermDescription);
    }

    // TODO
//    //    public function itShouldReturnSeoStructuredDataScript()
//    {
//        $script = $this->glossary1->toJsonLdScript();
//        dd($script);
//    }
}
