{{-- Categoria > Sottocategoria > Ambito of an exercise (ExerciseEditor), under the name. --}}
@php($areas = \App\Support\Gestionale\ExerciseAreas::class)
<div class="gest-exercise-fields">
    <label>
        <span>Categoria *</span>
        <select wire:model.live="category" x-on:change="changed()">
            <option value="">Scegli…</option>
            @foreach ($areas::categories() as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Sottocategoria *</span>
        <select wire:model.live="subcategory" x-on:change="changed()" @disabled($this->category === '')>
            <option value="">Scegli…</option>
            @foreach ($areas::subcategories($this->category) as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>
        <span>Ambito</span>
        <select wire:model.live="area" x-on:change="changed()" @disabled($this->subcategory === '')>
            <option value="">Scegli…</option>
            @foreach ($areas::areas($this->category, $this->subcategory) as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
    </label>
    @error('classification') <span class="gest-editor-error">{{ $message }}</span> @enderror
</div>
