@extends('layouts.backend')

@section('title')
    Dashboard
@endsection

@section('content')

    <!-- STATS: what is published on the website now -->
    <div>
        <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <dt class="text-sm font-medium text-gray-500 truncate">
                        Published posts
                    </dt>
                    <dd class="mt-1 text-3xl font-semibold text-gray-900">
                        {{ $totalPosts }}
                    </dd>
                </div>
            </div>
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <dt class="text-sm font-medium text-gray-500 truncate">
                        Published events
                    </dt>
                    <dd class="mt-1 text-3xl font-semibold text-gray-900">
                        {{ $totalEvents }}
                    </dd>
                </div>
            </div>
            <div class="bg-white overflow-hidden shadow rounded-lg">
                <div class="px-4 py-5 sm:p-6">
                    <dt class="text-sm font-medium text-gray-500 truncate">
                        Published testimonials
                    </dt>
                    <dd class="mt-1 text-3xl font-semibold text-gray-900">
                        {{ $totalTestimonials }}
                    </dd>
                </div>
            </div>
        </dl>
    </div>


    <div class="mt-8">
        <div class="md:grid md:grid-cols-6 md:gap-6">

            {{-- Glossary terms to complete --}}
            <div class="md:col-span-2">
                <h2 class="mb-4">Glossary terms to complete</h2>
                <ul class="bg-white overflow-hidden shadow rounded-lg p-6">
                    @forelse($unpublishedGlossaryTerms as $glossaryTerm)
                        <li><a class="textLink" href="{{route('glossaries.edit', $glossaryTerm->id)}}">{{$glossaryTerm->term}}</a></li>
                    @empty
                        <li>There are not glossary terms to complete.</li>
                    @endforelse
                </ul>
            </div>

            {{-- Latest insights --}}
            <div class="md:col-span-4">
                {{-- No published quote for the backend: no box. --}}
                @if ($quote)
                <div class="mb-4">
                    <h2 class="mb-4">Inspiration</h2>
                    <div class="bg-amber-100 overflow-hidden shadow rounded-lg p-6">
                        <div class="text-6xl text-amber-500 text-left leading-tight h-3 font-serif mb-6" aria-hidden="true">“</div>
                        <div class="italic mb-2 ml-10 -mt-6">{{$quote->description}}</div>
                        <div class="text-4xl text-amber-500 text-right leading-tight h-3 font-serif -mt-6" aria-hidden="true">”</div>
                        <div class="mt-4 ml-10">
                        {{$quote->author}}
                        </div>
                    </div>
                </div>
                @endif

                <div>
                    <h2 class="mb-4">Latest insights</h2>
                    <ul class="bg-white overflow-hidden shadow rounded-lg p-6">
                        @forelse($latestInsights as $insight)
                            <li><a class="textLink" href="{{route('insights.edit', $insight->slug)}}">{{$insight->title}}</a></li>
                        @empty
                            <li>There are no insights</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
