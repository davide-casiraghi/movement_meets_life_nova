{{-- List of articles, with the image when there is one --}}
<ul class="grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($articles as $article)
        @php($image = $article->getFirstMedia('introimage'))
        <li>
            <a href="{{ $article->publicUrl() }}" class="group block">
                @if ($image)
                    <img src="{{ $image->hasGeneratedConversion('facebook') ? $image->getUrl('facebook') : $image->getUrl() }}" alt="" loading="lazy" class="mb-4 aspect-video w-full rounded-lg object-cover">
                @endif
                <span class="block text-xl leading-snug font-bold group-hover:text-primary-600">{{ $article->title }}</span>
                <span class="mt-2 block text-primary-800">@lang('post.reading_time', ['minutes' => $article->readingTime('minutes')])</span>
            </a>
        </li>
    @endforeach
</ul>
