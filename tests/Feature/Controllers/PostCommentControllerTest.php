<?php

namespace Tests\Feature\Controllers;

use App\Models\Comment;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** The comments of the articles, with the sum to solve, on both websites. */
class PostCommentControllerTest extends TestCase
{
    use RefreshDatabase;

    private Post $post;

    private string $page;

    private string $action;

    protected function setUp(): void
    {
        parent::setUp();

        config(['honeypot.enabled' => false]);
        $this->seed();
        UserProfile::factory()->create(['user_id' => User::factory()->create(['id' => 1])->id]);
    }

    /** @return array<string, array{string}> */
    public static function sites(): array
    {
        return ['mml' => ['mml'], 'fisio' => ['fisio']];
    }

    private function openArticle(string $site): void
    {
        $this->post = Post::factory()->create([
            'category_id' => PostCategory::where('name', 'like', '%Blog%')->firstOrFail()->id,
            'site' => $site,
            'title' => ['en' => 'Running', 'it' => 'La corsa'],
        ])->setStatus('published');
        $this->page = $site === 'fisio' ? 'http://iltuofisio.test/articoli/la-corsa' : 'http://localhost/posts/la-corsa';
    }

    /** @return array{id: string, sum: int} the sum shown in the page */
    private function readSum(): array
    {
        $html = $this->get($this->page)->assertOk()->getContent();
        $this->assertSame(1, preg_match('/Quanto fa (\d) \+ (\d)\?/', $html, $numbers));
        $this->assertSame(1, preg_match('/name="captcha_id" value="(\w+)"/', $html, $id));
        $this->assertSame(1, preg_match('/<form id="comment-form" method="POST" action="([^"]+)"/', $html, $action));
        $this->action = $action[1];

        return ['id' => $id[1], 'sum' => $numbers[1] + $numbers[2]];
    }

    private function comment(array $data): TestResponse
    {
        return $this->from($this->page)->post($this->action, $data + [
            'post_id' => $this->post->id,
            'body' => 'Bell\'articolo',
            'name' => 'Anna',
            'email' => 'anna@example.com',
        ]);
    }

    #[Test]
    #[DataProvider('sites')]
    public function theRightSumPublishesTheCommentOnlyOnce(string $site): void
    {
        $this->openArticle($site);
        $sum = $this->readSum();
        $data = ['captcha_id' => $sum['id'], 'captcha_answer' => (string) $sum['sum']];

        $this->comment($data)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(1, Comment::count());

        $this->comment($data)->assertSessionHasErrors('captcha_answer');
        $this->assertSame(1, Comment::count());
    }

    #[Test]
    #[DataProvider('sites')]
    public function aWrongSumBringsBackToTheFormWithTheTextStillThere(string $site): void
    {
        $this->openArticle($site);
        $sum = $this->readSum();

        $this->comment(['captcha_id' => $sum['id'], 'captcha_answer' => (string) ($sum['sum'] + 1)])
            ->assertRedirect($this->page.'#comment-form')
            ->assertSessionHasErrors(['captcha_answer' => __('comment.captcha_wrong')]);
        $this->get($this->page)->assertSee(__('comment.captcha_wrong'))->assertSee('Bell\'articolo');
        $this->assertSame(0, Comment::count());
    }

    #[Test]
    public function withoutTheSumNothingIsPublished(): void
    {
        $this->openArticle('mml');
        $sum = $this->readSum();

        $this->comment([])->assertSessionHasErrors('captcha_answer');
        $this->comment(['captcha_id' => 'invented', 'captcha_answer' => (string) $sum['sum']])->assertSessionHasErrors('captcha_answer');
        $this->comment(['captcha_id' => ['x'], 'captcha_answer' => ['x']])->assertSessionHasErrors('captcha_answer');
        $this->assertSame(0, Comment::count());
    }

    #[Test]
    public function twoArticlesOpenTogetherBothWork(): void
    {
        $this->openArticle('mml');
        $first = $this->readSum();
        $this->readSum();

        $this->comment(['captcha_id' => $first['id'], 'captcha_answer' => (string) $first['sum']])->assertSessionHasNoErrors();
        $this->assertSame(1, Comment::count());
    }

    #[Test]
    #[DataProvider('sites')]
    public function theHtmlOfACommentIsShownAsTextAndNotRun(string $site): void
    {
        $this->openArticle($site);
        $this->post->comments()->create(['name' => 'Anna', 'email' => 'anna@example.com', 'body' => "Prima riga\n<script>alert('x')</script>"]);

        $this->get($this->page)->assertOk()
            ->assertDontSee("<script>alert('x')", false)
            ->assertSee("Prima riga<br />\n&lt;script&gt;alert(", false);
    }
}
