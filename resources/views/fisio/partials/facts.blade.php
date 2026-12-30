{{-- Prices and hours at a glance --}}
<dl class="grid grid-cols-2 border-y border-primary-200 lg:grid-cols-4">
    @foreach (__('fisio.facts') as [$label, $value, $detail])
        <div class="py-6 pr-4">
            <dt>{{ $label }}</dt>
            <dd class="mt-1">
                <span class="block text-3xl font-bold tracking-tight whitespace-nowrap text-primary-700">{{ $value }}</span>
                <span class="text-primary-800">{{ $detail }}</span>
            </dd>
        </div>
    @endforeach
</dl>
