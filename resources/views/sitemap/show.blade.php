@extends('layouts.backend')

@section('title')
    Sitemap
@endsection

@section('subTitle')
    @if($updatedAt)
        {{ $total }} URLs, last updated {{ $updatedAt->format('d/m/Y H:i') }}.
    @endif
@endsection

@section('buttons')
    {{-- Regenerates public/sitemap.xml (POST), then comes back here. --}}
    <form action="{{ route('sitemap.generate') }}" method="POST">
        @csrf
        <button type="submit"
                class="inline-flex items-center border font-medium focus:outline-hidden focus:ring-2 focus:ring-offset-2 border-transparent shadow-xs text-white bg-indigo-600 hover:bg-indigo-700 px-2.5 py-1.5 text-xs rounded-sm mb-4">
            <svg class="h-4 w-4 mr-1.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Update sitemap
        </button>
    </form>
@endsection

@section('content')

    <div class="bg-white shadow-sm overflow-hidden sm:rounded-md p-6">
        @if($total === 0)
            <p class="text-sm text-gray-500">
                The sitemap has not been generated yet. Use "Update sitemap" at the top right to create it.
            </p>
        @else
            @if($tree['url'])
                <p class="text-sm mb-3">
                    <a href="{{ $tree['url'] }}" target="_blank" rel="noopener" class="font-medium text-indigo-600 hover:underline">/ (home)</a>
                </p>
            @endif

            @include('partials.sitemap.node', ['children' => $tree['children'], 'root' => true])
        @endif
    </div>

@endsection
