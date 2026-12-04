<li>
    <div class="flex items-center gap-4 px-4 sm:px-6">
        {{-- In the form "Elimina selezionati" (resources/views/dbBackupFiles/index.blade.php). --}}
        <input type="checkbox" name="files[]" value="{{ $databaseBackupFile }}" form="backups-bulk-delete"
               x-model="selected" aria-label="Seleziona {{ $databaseBackupFile }}"
               class="h-4 w-4 shrink-0 rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500">
        <a href="{{ route('databaseBackups.download', $databaseBackupFile) }}" class="block flex-1 min-w-0 py-4 hover:bg-gray-50">
            <p class="text-sm font-medium text-indigo-600 truncate">
                {{ $databaseBackupFile }}
            </p>
        </a>
        <span class="shrink-0 text-sm text-gray-500 tabular-nums">{{ $sizes[$databaseBackupFile] }}</span>
    </div>
</li>
