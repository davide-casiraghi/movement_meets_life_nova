@extends('layouts.backend')

@section('title')
    Database backup files
@endsection

@section('content')

    {{-- Tailwind Component: https://tailwindui.com/components/application-ui/lists/stacked-lists--}}
    <div class="bg-white shadow-sm overflow-hidden sm:rounded-md">
        <ul class="divide-y divide-gray-200">
            @forelse($databaseBackupFiles as $databaseBackupFile)
                @include('partials.dbBackupFiles.indexItem', [
                    'databaseBackupFile' => $databaseBackupFile
                ])
            @empty
                <li class="px-4 py-6 sm:px-6 text-sm text-gray-500">Nessun backup trovato.</li>
            @endforelse
        </ul>
    </div>

@endsection
