@if (! empty($items))
    <ul class="mt-3 space-y-2">
        @foreach ($items as $item)
            @php
                $value = is_array($item) ? ($item['value'] ?? '') : $item;
                $sourceUrl = is_array($item) ? ($item['source_url'] ?? null) : null;
                $method = is_array($item) ? ($item['method'] ?? null) : null;
                $confidence = is_array($item) ? ($item['confidence'] ?? null) : null;
            @endphp

            @if ($value)
                <li class="rounded-md bg-zinc-950 px-3 py-2">
                    <div class="break-words text-zinc-100">{{ $value }}</div>
                    <div class="mt-1 flex flex-wrap gap-2 text-xs text-zinc-500">
                        @if ($method)
                            <span>{{ $method }}</span>
                        @endif

                        @if ($confidence)
                            <span>{{ $confidence }}% confidence</span>
                        @endif

                        @if ($sourceUrl)
                            <a href="{{ $sourceUrl }}" target="_blank" rel="noreferrer" class="text-blue-300 hover:text-blue-200">source</a>
                        @endif
                    </div>
                </li>
            @endif
        @endforeach
    </ul>
@else
    <p class="mt-3 text-zinc-500">None found.</p>
@endif
