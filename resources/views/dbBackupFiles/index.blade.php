@extends('layouts.backend')

@section('title')
    Database backup files
@endsection

@section('subTitle')
    I backup comprendono il database, gli allegati caricati nelle schede dei pazienti, i documenti firmati dai pazienti, i PDF delle fatture passive e le immagini del sito: intro image, immagini nei testi di post e articoli, immagini degli eventi, foto dei testimonial, avatar, bandiere e immagini delle pagine statiche.
@endsection

@section('buttons')
    <div class="flex flex-col items-end">
    {{-- Runs the encrypted backup now (POST), then comes back here. --}}
    <form action="{{ route('databaseBackups.run') }}" method="POST" x-data="{ running: false }" x-on:submit="running = true">
        @csrf
        <button type="submit" x-bind:disabled="running"
                class="inline-flex items-center border font-medium focus:outline-hidden focus:ring-2 focus:ring-offset-2 border-transparent shadow-xs text-white bg-indigo-600 hover:bg-indigo-700 px-2.5 py-1.5 text-xs rounded-sm mb-4 disabled:opacity-60 disabled:cursor-wait">
            <svg class="h-4 w-4 mr-1.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
            </svg>
            <span x-text="running ? 'Backup in corso…' : 'Backup now'">Backup now</span>
        </button>
    </form>
    {{-- The 20 largest files that go in the backup. --}}
    <a href="{{ route('databaseBackups.largeFiles') }}"
       class="inline-flex items-center border font-medium focus:outline-hidden focus:ring-2 focus:ring-offset-2 border-transparent shadow-xs text-white bg-gray-700 hover:bg-gray-800 px-2.5 py-1.5 text-xs rounded-sm mb-4">
        <svg class="h-4 w-4 mr-1.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12" />
        </svg>
        Large files
    </a>
    </div>
@endsection

@section('content')
    {{-- The list with checkboxes ("seleziona tutti" = the backups of this page) and "Elimina selezionati"
         (the only way to delete); the checkboxes are tied to the bulk form by form="…". --}}
    {{-- "Backup now" on Laravel Cloud runs in the background: its state. --}}
    @if (\App\Services\Gestionale\BackupRequests::inBackground())
        @if (\App\Services\Gestionale\BackupRequests::pending())
            <div class="bg-blue-100 border border-blue-400 text-blue-800 px-4 py-3 rounded-sm mb-4" role="status">Backup in corso… Ricarica la pagina tra qualche minuto.</div>
        @elseif (($last = \App\Services\Gestionale\BackupRequests::last()) && ! $last['ok'] && \Carbon\Carbon::parse($last['at'])->gt(now()->subDay()))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-sm mb-4" role="alert">L'ultimo backup avviato con "Backup now" non è riuscito ({{ \Carbon\Carbon::parse($last['at'])->setTimezone(config('gestionale.timezone'))->format('d-m-Y H:i') }}): {{ $last['output'] ?: 'vedi i log.' }}</div>
        @endif
    @endif
    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-sm mb-4" role="alert">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-sm mb-4" role="alert">{{ session('error') }}</div>
    @endif
    @error('files')
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-sm mb-4" role="alert">{{ $message }}</div>
    @enderror

    @php($pageFiles = $databaseBackupFiles->items())
    <div x-data="{
            all: @js($pageFiles),
            selected: [],
            get allChecked() { return this.all.length > 0 && this.selected.length === this.all.length },
            toggleAll() { this.selected = this.allChecked ? [] : [...this.all] },
         }">
        <form id="backups-bulk-delete" method="POST" action="{{ route('databaseBackups.destroyMany') }}"
              x-on:submit="if (! confirm(selected.length === 1 ? 'Eliminare il backup selezionato?' : 'Eliminare i ' + selected.length + ' backup selezionati?')) $event.preventDefault()">
            @csrf
            @method('DELETE')
            <input type="hidden" name="page" value="{{ $databaseBackupFiles->currentPage() }}">
            <input type="hidden" name="perPage" value="{{ $perPage }}">
        </form>

        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div class="flex items-center gap-3">
                <button type="submit" form="backups-bulk-delete" x-bind:disabled="selected.length === 0"
                        class="inline-flex items-center border font-medium focus:outline-hidden focus:ring-2 focus:ring-offset-2 border-transparent shadow-xs text-white bg-red-600 hover:bg-red-700 px-2.5 py-1.5 text-xs rounded-sm disabled:opacity-40 disabled:cursor-not-allowed">
                    <svg class="h-4 w-4 mr-1.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    Elimina selezionati
                </button>
                <span class="text-sm text-gray-500" x-show="selected.length > 0" x-text="selected.length === 1 ? '1 selezionato' : selected.length + ' selezionati'"></span>
            </div>
            <div class="flex items-center gap-2 text-sm text-gray-600">
                <span>Per pagina:</span>
                @foreach ($perPageOptions as $option)
                    @if ($option === $perPage)
                        <span class="px-2 py-0.5 rounded-sm bg-indigo-600 text-white font-medium">{{ $option }}</span>
                    @else
                        <a href="{{ route('databaseBackups.index', ['perPage' => $option]) }}" class="px-2 py-0.5 rounded-sm text-indigo-600 hover:bg-indigo-50">{{ $option }}</a>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Tailwind Component: https://tailwindui.com/components/application-ui/lists/stacked-lists--}}
        <div class="bg-white shadow-sm overflow-hidden sm:rounded-md">
            <ul class="divide-y divide-gray-200">
                @if (count($pageFiles))
                    <li class="px-4 py-3 sm:px-6 bg-gray-50">
                        <label class="inline-flex items-center gap-3 text-sm font-medium text-gray-700 cursor-pointer">
                            <input type="checkbox" class="h-4 w-4 rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                   x-bind:checked="allChecked" x-on:change="toggleAll()">
                            Seleziona tutti quelli mostrati nella pagina
                        </label>
                    </li>
                @endif
                @forelse($pageFiles as $databaseBackupFile)
                    @include('partials.dbBackupFiles.indexItem', [
                        'databaseBackupFile' => $databaseBackupFile
                    ])
                @empty
                    <li class="px-4 py-6 sm:px-6 text-sm text-gray-500">Nessun backup trovato.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="my-5">
        {{ $databaseBackupFiles->links() }}
    </div>
@endsection
