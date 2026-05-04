@if (! empty($items))
    <ul class="mt-3 space-y-2">
        @foreach ($items as $item)
            <li>
                @php
                    $url = is_array($item) ? ($item['url'] ?? null) : $item;
                    $label = is_array($item) ? ($item['label'] ?? $url) : $item;
                @endphp

                @if ($url)
                <a href="{{ $url }}" target="_blank" rel="noreferrer" class="block break-all rounded-md bg-zinc-950 px-3 py-2 text-blue-300 hover:text-blue-200">
                    {{ $label }}
                </a>
                @endif
            </li>
        @endforeach
    </ul>
@else
    <p class="mt-3 text-zinc-500">None found.</p>
@endif
