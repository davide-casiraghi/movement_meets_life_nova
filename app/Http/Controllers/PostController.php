<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Http\Requests\PostCategoryStoreRequest;
use App\Http\Requests\PostSearchRequest;
use App\Http\Requests\PostStoreRequest;
use App\Models\Post;
use App\Services\PostCategoryService;
use App\Services\PostService;
use App\Services\TagService;
use App\Support\Site;
use App\Traits\CheckPermission;
use Illuminate\Http\RedirectResponse;

use Illuminate\View\View;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class PostController extends Controller
{
    use CheckPermission;

    private PostService $postService;
    private PostCategoryService $postCategoryService;
    private TagService $tagService;

    /**
     * PostController constructor.
     *
     * @param \App\Services\PostService $postService
     * @param \App\Services\PostCategoryService $postCategoryService
     * @param \App\Services\TagService $tagService
     */
    public function __construct(
        PostService $postService,
        PostCategoryService $postCategoryService,
        TagService $tagService
    ) {
        $this->postService = $postService;
        $this->postCategoryService = $postCategoryService;
        $this->tagService = $tagService;
    }

    /**
     * Display a listing of the resource.
     *
     * @param \App\Http\Requests\PostSearchRequest $request
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
     */
    public function index(PostSearchRequest $request): View
    {
        $this->checkPermission('posts.view');

        $searchParameters = Helper::getSearchParameters($request, Post::SEARCH_PARAMETERS);
        $posts = $this->postService->getPosts(20, $searchParameters);
        $categories = $this->postCategoryService->getPostCategories();
        $statuses = Post::PUBLISHING_STATUS;

        return view('posts.index', [
            'posts' => $posts,
            'categories' => $categories,
            'searchParameters' => $searchParameters,
            'statuses' => $statuses,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
     */
    public function create(): View
    {
        $this->checkPermission('posts.create');

        $categories = $this->postCategoryService->getPostCategories();
        $countriesAvailableForTranslations = LaravelLocalization::getSupportedLocales();
        $tags = $this->tagService->getTags();

        return view('posts.create', [
            'categories' => $categories,
            'countriesAvailableForTranslations' => $countriesAvailableForTranslations,
            'tags' => $tags,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \App\Http\Requests\PostStoreRequest $request
     *
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Spatie\ModelStatus\Exceptions\InvalidStatus
     */
    public function store(PostStoreRequest $request): RedirectResponse
    {
        $this->checkPermission('posts.create');

        $this->postService->createPost($request);

        return redirect()->route('posts.index')
            ->with('success', 'Post updated successfully');
    }

    /**
     * Display the specified resource.
     *
     * @param string $postSlug
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
     */
    public function show(string $postSlug)
    {
        $post = $this->postService->getBySlug($postSlug);

        if (is_null($post)) {
            // Old address (slug before the translation of the slugs) or slug of another language
            $post = $this->postService->getByLegacyOrOtherLanguageSlug($postSlug);

            if (is_null($post)) {
                return redirect()->route('home');
            }

            if ($post->hasMovedToFisio()) {
                return redirect()->away($post->publicUrl(), 301);
            }

            // Slug in the current language (or in the fallback one if the post is not translated)
            $currentSlug = $post->slug;
            if (filled($currentSlug) && $currentSlug !== $postSlug) {
                return redirect()->route('posts.show', $currentSlug, 301);
            }
        }

        if ($post->hasMovedToFisio()) {
            return redirect()->away($post->publicUrl(), 301);
        }

        $post['body'] = $this->postService->getPostBody($post);
        $localizedUrls = $this->postService->getLocalizedUrls($post);

        return view('posts.show', compact('post', 'localizedUrls'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $postId
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
     */
    public function edit(int $postId)
    {
        $this->checkPermission('posts.edit');

        $post = $this->postService->getById($postId);
        $categories = $this->postCategoryService->getPostCategories();
        $countriesAvailableForTranslations = LaravelLocalization::getSupportedLocales();
        $tags = $this->tagService->getTags();

        return view('posts.edit', [
            'post' => $post,
            'categories' => $categories,
            'countriesAvailableForTranslations' => $countriesAvailableForTranslations,
            'tags' => $tags,
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \App\Http\Requests\PostStoreRequest $request
     * @param int $postId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(PostStoreRequest $request, int $postId): RedirectResponse
    {
        $this->checkPermission('posts.edit');

        $this->postService->updatePost($request, $postId);

        return redirect()->route('posts.index')
            ->with('success', 'Post updated successfully');
    }

    /**
     * Switch the post between published and unpublished.
     *
     * @param int $postId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function toggleStatus(int $postId): RedirectResponse
    {
        $this->checkPermission('posts.edit');

        $post = $this->postService->getById($postId);
        $newStatus = $post->isPublished() ? 'unpublished' : 'published';
        $post->setStatus($newStatus);

        return redirect()->back()
            ->with('success', "Post {$newStatus} successfully");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $postId
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(int $postId): RedirectResponse
    {
        $this->checkPermission('posts.delete');

        $this->postService->deletePost($postId);

        return redirect()->route('posts.index')
            ->with('success', 'Post deleted successfully');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\View\View
     */
    public function blog()
    {
        $blogCategoryId = $this->postCategoryService->getIdByCategoryName('blog');

        $posts = $this->postService->getPosts(5, [
          'status' => 'published',
          'categoryId' => $blogCategoryId,
          'site' => Site::launched() ? Site::MML : null,
        ]);

        return view('posts.blog', [
            'posts' => $posts,
        ]);
    }
}
