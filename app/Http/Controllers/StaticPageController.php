<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\PostCategoryService;
use App\Services\PostService;
use App\Services\Snippets\GalleryMasonryService;
use App\Services\StaticPageService;
use App\Support\Site;
use Illuminate\Http\Request;
use App\Services\TestimonialService;

class StaticPageController extends Controller
{
    /** Posts in the blog carousel of the Fisioterapia page (partials/blog_carousel). */
    private const CAROUSEL_POSTS_NUMBER = 12;

    private StaticPageService $staticPageService;
    private TestimonialService $testimonialService;

    /**
     * Create a new controller instance.
     *
     * @param  StaticPageService  $staticPageService
     * @param  TestimonialService  $testimonialService
     */
    public function __construct(
        StaticPageService $staticPageService,
        TestimonialService $testimonialService
    ) {
        $this->staticPageService = $staticPageService;
        $this->testimonialService = $testimonialService;
    }

    /**
     * Show the about me page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function aboutMe()
    {
      return view('pages.aboutMe');
    }

    /**
     * Show the treatments page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function treatments()
    {
        //return view('pages.treatments');
        $testimonials = $this->testimonialService->getTestimonials(null, ['status' => 'published']);
        return view('pages.treatments', [
            'testimonials' => $testimonials,
        ]);
    }

    /**
     * Show the treatmentsLearnMore page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function treatmentsLearnMore()
    {
        return view('pages.treatmentsLearnMore');
    }

    /**
     * Show the Contact Improvisation page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     * @throws \Spatie\ModelStatus\Exceptions\InvalidStatus
     */
    public function contactImprovisation()
    {
        //$gallery1Html = $this->staticPageService->getStaticGalleryHtml('contact improvisation', true);

        return view('pages.contactImprovisation', [
            //'gallery1Html' => $gallery1Html,
        ]);
    }
    
    /**
     * Show the physiotherapy page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function physiotherapy(PostService $postService, PostCategoryService $postCategoryService)
    {
        // The home of the physiotherapy website takes its place.
        if (Site::launched()) {
            return redirect()->away(Site::fisioUrl(), 301);
        }

        // Blog carousel at the bottom of the page: latest blog posts with an intro image.
        $carouselPosts = $postService->getPosts(null, [
            'status' => 'published',
            'categoryId' => $postCategoryService->getIdByCategoryName('blog'),
            'hasIntroImage' => true,
        ])->take(self::CAROUSEL_POSTS_NUMBER);

        return view('pages.physiotherapy', ['carouselPosts' => $carouselPosts]);
    }

    /**
     * Show the Water Contact page.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     * @throws \Spatie\ModelStatus\Exceptions\InvalidStatus
     */
    public function waterContact()
    {
        return view('pages.waterContact');
    }


}
