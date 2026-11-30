{{-- Table footer of Modulistica: "Per pagina" on the left, « Indietro 1 2 Avanti » on the right. --}}
@php
    $livewire = \Livewire\Livewire::current();
    $records = $livewire?->getTableRecords();
@endphp

@if ($records instanceof \Illuminate\Pagination\LengthAwarePaginator && $records->total() > 0)
    @php
        $pageName = $livewire->getTablePaginationPageName();
        $current = $records->currentPage();
        $last = $records->lastPage();
    @endphp

    <div class="gest-table-footer">
        <label class="gest-per-page">
            <span>Per pagina</span>
            <select wire:model.live="tableRecordsPerPage">
                @foreach ($livewire->getTable()->getPaginationPageOptions() as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </label>

        <nav class="gest-pager" aria-label="Navigazione pagine">
            <button type="button" @disabled($current <= 1) wire:click="gotoPage(1, '{{ $pageName }}')" aria-label="Prima pagina">«</button>
            <button type="button" @disabled($current <= 1) wire:click="previousPage('{{ $pageName }}')">Indietro</button>
            @foreach (range(1, $last) as $page)
                <button type="button" @class(['gest-pager-active' => $page === $current]) @if ($page === $current) aria-current="page" @endif wire:click="gotoPage({{ $page }}, '{{ $pageName }}')">{{ $page }}</button>
            @endforeach
            <button type="button" @disabled($current >= $last) wire:click="nextPage('{{ $pageName }}')">Avanti</button>
            <button type="button" @disabled($current >= $last) wire:click="gotoPage({{ $last }}, '{{ $pageName }}')" aria-label="Ultima pagina">»</button>
        </nav>
    </div>
@endif
