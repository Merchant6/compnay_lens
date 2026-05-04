@if (! empty($items))
    <ul class="mt-3 space-y-2 text-zinc-100">
        @foreach ($items as $item)
            <li class="rounded-md bg-zinc-950 px-3 py-2">{{ $item }}</li>
        @endforeach
    </ul>
@else
    <p class="mt-3 text-zinc-500">None found.</p>
@endif
