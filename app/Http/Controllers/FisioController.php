<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactMeStoreRequest;
use App\Mail\FisioContactAutoResponse;
use App\Models\Post;
use App\Services\NotificationService;
use App\Services\PostCategoryService;
use App\Services\PostService;
use App\Support\Gestionale\Studio;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/** Pages of the physiotherapy website, iltuofisio.it (routes/fisio.php, resources/views/fisio). */
class FisioController extends Controller
{
    private const HOME_ARTICLES = 6;

    public function __construct(
        private PostService $postService,
        private PostCategoryService $postCategoryService,
    ) {}

    public function home(): View
    {
        return view('fisio.home', ['articles' => $this->publishedArticles()->take(self::HOME_ARTICLES)]);
    }

    public function services(): View
    {
        return view('fisio.services');
    }

    public function homeVisits(): View
    {
        return view('fisio.home-visits');
    }

    public function prices(): View
    {
        return view('fisio.prices');
    }

    public function about(): View
    {
        return view('fisio.about');
    }

    public function booking(): View
    {
        return view('fisio.booking');
    }

    public function privacy(): View
    {
        return view('fisio.privacy', ['studio' => Studio::config()]);
    }

    public function articles(): View
    {
        return view('fisio.articles', ['articles' => $this->publishedArticles()]);
    }

    public function article(string $slug): View|RedirectResponse
    {
        $post = $this->postService->getBySlug($slug)
            ?? $this->postService->getByLegacyOrOtherLanguageSlug($slug);

        abort_if($post === null || $post->site !== Site::FISIO || ! $post->isPublished(), 404);

        if (filled($post->slug) && $post->slug !== $slug) {
            return redirect()->to($post->publicUrl(), 301);
        }

        return view('fisio.article', [
            'body' => $this->postService->getPostBody($post),
            'post' => $post,
            'localizedUrls' => $this->postService->getLocalizedUrls($post),
        ]);
    }

    public function contact(): View
    {
        return view('fisio.contact');
    }

    public function storeContact(ContactMeStoreRequest $request, NotificationService $notificationService): RedirectResponse
    {
        $data = $request->validated();

        $notificationService->sendEmailContactMe($data, 1);
        Mail::to($data['email'])->send(new FisioContactAutoResponse($data['name']));

        return back()->with('success', __('fisio.contact.sent'));
    }

    /** @return \Illuminate\Support\Collection<int, Post> the published articles, newest first */
    private function publishedArticles()
    {
        return $this->postService->getPosts(null, [
            'status' => 'published',
            'categoryId' => $this->postCategoryService->getIdByCategoryName('blog'),
            'site' => Site::FISIO,
        ]);
    }
}
