@extends('layouts.backend')

@section('title')
    Large files
@endsection

@section('subTitle')
    I 20 file più grandi che vengono inclusi nel backup (allegati dei pazienti, documenti firmati, fatture passive e immagini del sito). Il database non è compreso.
@endsection

@section('buttons')
    <a href="{{ route('databaseBackups.index') }}"
       class="inline-flex items-center border font-medium focus:outline-hidden focus:ring-2 focus:ring-offset-2 border-gray-300 shadow-xs text-gray-700 bg-white hover:bg-gray-50 px-2.5 py-1.5 text-xs rounded-sm mb-4">
        ← Torna ai backup
    </a>
@endsection

@section('content')
    <div class="bg-white shadow-sm overflow-hidden sm:rounded-md">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left font-medium text-gray-700 w-12">#</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium text-gray-700">File</th>
                    <th scope="col" class="px-4 py-3 text-left font-medium text-gray-700">Dove è usato</th>
                    <th scope="col" class="px-4 py-3 text-right font-medium text-gray-700 w-32">Dimensione</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @forelse ($files as $file)
                    <tr>
                        <td class="px-4 py-3 text-gray-500">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 text-gray-900 break-all">{{ $file['path'] }}</td>
                        <td class="px-4 py-3">
                            @forelse ($file['usage'] as $use)
                                <div>
                                    @if ($use['url'])
                                        <a href="{{ $use['url'] }}" target="_blank" rel="noopener" class="text-indigo-600 hover:text-indigo-800 hover:underline">{{ $use['label'] }}</a>
                                    @else
                                        <span class="text-gray-700">{{ $use['label'] }}</span>
                                    @endif
                                </div>
                            @empty
                                <span class="text-gray-400">Non usato</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 whitespace-nowrap">{{ $file['formatted'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-gray-500">Nessun file da includere nel backup.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
