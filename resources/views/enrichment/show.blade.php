<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $enrichmentRequest->input_company_name }} | CompanyLens</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100">
    <main class="mx-auto w-full max-w-5xl px-6 py-10">
        <nav class="mb-8">
            <a href="{{ route('enrichments.index') }}" class="text-sm font-medium text-blue-300 hover:text-blue-200">New enrichment</a>
        </nav>

        @if ($enrichmentRequest->error_message)
            <div class="mb-6 rounded-md border border-amber-400/30 bg-amber-400/10 p-4 text-sm text-amber-100">
                {{ $enrichmentRequest->error_message }}
            </div>
        @endif

        <section class="mb-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm uppercase tracking-wide text-zinc-500">{{ $enrichmentRequest->status }}</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                        {{ $enrichmentRequest->input_company_name }}
                    </h1>
                    <p class="mt-2 text-zinc-400">Public-source matches for "{{ $enrichmentRequest->normalized_query }}"</p>
                    <p class="mt-1 text-zinc-500">{{ $enrichmentRequest->input_mailing_address }}</p>
                </div>

                @if ($result)
                    <div class="rounded-md border border-zinc-800 bg-zinc-900 px-4 py-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Top Match Confidence</p>
                        <p class="text-2xl font-semibold text-white">{{ $result->confidence_score ?? 0 }}%</p>
                    </div>
                @endif
            </div>
        </section>

        @if (! $result)
            <section class="rounded-lg border border-zinc-800 bg-zinc-900 p-6">
                <p class="text-zinc-300">No enrichment result was saved for this request.</p>
            </section>
        @else
            <section class="grid gap-4 md:grid-cols-2">
                <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-5 md:col-span-2">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-400">Matching Companies</h2>

                    @if (! empty($result->company_matches))
                        <div class="mt-4 space-y-3">
                            @foreach ($result->company_matches as $match)
                                <article class="rounded-md border border-zinc-800 bg-zinc-950 p-4">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                        <div>
                                            <h3 class="text-lg font-semibold text-white">{{ $match['name'] ?? 'Unknown company' }}</h3>
                                            <p class="mt-1 text-sm text-zinc-400">
                                                {{ $match['source'] ?? 'Public source' }}
                                                @if (! empty($match['category']))
                                                    · {{ $match['category'] }}
                                                @endif
                                                @if (! empty($match['description']))
                                                    · {{ $match['description'] }}
                                                @endif
                                            </p>
                                        </div>

                                        <div class="shrink-0 rounded-md border border-zinc-800 bg-zinc-900 px-3 py-2">
                                            <p class="text-xs uppercase tracking-wide text-zinc-500">Confidence</p>
                                            <p class="mt-1 text-lg font-semibold text-white">{{ $match['confidence_score'] ?? 0 }}%</p>
                                        </div>
                                    </div>

                                    @if (! empty($match['identifiers']))
                                        <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-3">
                                            @foreach ($match['identifiers'] as $label => $value)
                                                @if ($value)
                                                    <div class="rounded-md bg-zinc-900 px-3 py-2">
                                                        <dt class="text-zinc-500">{{ $label }}</dt>
                                                        <dd class="mt-1 text-zinc-100">{{ $value }}</dd>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </dl>
                                    @endif

                                    @if (! empty($match['contacts']))
                                        <div class="mt-4 rounded-md border border-zinc-800 bg-zinc-900 p-3">
                                            <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Contact Information</h4>

                                            @if (! empty($match['contacts']['key_contacts']))
                                                <div class="mt-3">
                                                    <p class="text-sm text-zinc-500">Decision-Maker Candidates</p>
                                                    <div class="mt-2 space-y-2">
                                                        @foreach ($match['contacts']['key_contacts'] as $contact)
                                                            <div class="rounded-md bg-zinc-950 px-3 py-2 text-sm">
                                                                <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                                                    <div>
                                                                        <p class="font-medium text-zinc-100">{{ $contact['contact_name'] ?? 'Unknown contact' }}</p>
                                                                        <p class="text-zinc-400">{{ $contact['contact_role'] ?? 'Unknown role' }}</p>
                                                                        <p class="mt-1 text-zinc-300">
                                                                            {{ $contact['contact_email_or_phone'] ?: 'No reachable email or phone above confidence threshold.' }}
                                                                        </p>
                                                                    </div>
                                                                    <div class="text-left sm:text-right">
                                                                        <p class="text-zinc-100">{{ $contact['confidence_score'] ?? 0 }}%</p>
                                                                        <p class="{{ ! empty($contact['needs_human_review']) ? 'text-amber-300' : 'text-emerald-300' }}">
                                                                            {{ ! empty($contact['needs_human_review']) ? 'Needs review' : 'Ready to use' }}
                                                                        </p>
                                                                    </div>
                                                                </div>

                                                                @if (! empty($contact['source_urls']))
                                                                    <p class="mt-2 break-all text-xs text-zinc-500">{{ $contact['source_urls'] }}</p>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="mt-3 grid gap-3 text-sm lg:grid-cols-4">
                                                <div>
                                                    <p class="text-zinc-500">Websites</p>
                                                    @include('enrichment.partials.links', ['items' => $match['contacts']['websites'] ?? []])
                                                </div>

                                                <div>
                                                    <p class="text-zinc-500">Addresses</p>
                                                    @include('enrichment.partials.contact-items', ['items' => $match['contacts']['addresses'] ?? []])
                                                </div>

                                                <div>
                                                    <p class="text-zinc-500">Emails</p>
                                                    @include('enrichment.partials.contact-items', ['items' => $match['contacts']['emails'] ?? []])
                                                </div>

                                                <div>
                                                    <p class="text-zinc-500">Phones</p>
                                                    @include('enrichment.partials.contact-items', ['items' => $match['contacts']['phones'] ?? []])
                                                </div>
                                            </div>

                                            @if (! empty($match['contacts']['contact_pages']))
                                                <div class="mt-3">
                                                    <p class="text-sm text-zinc-500">Contact Pages</p>
                                                    @include('enrichment.partials.contact-items', ['items' => $match['contacts']['contact_pages']])
                                                </div>
                                            @endif

                                            @if (! empty($match['contacts']['notes']))
                                                <ul class="mt-3 space-y-1 text-sm text-zinc-400">
                                                    @foreach ($match['contacts']['notes'] as $note)
                                                        <li>{{ $note }}</li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                        </div>
                                    @endif

                                    @if (! empty($match['source_checks']))
                                        <div class="mt-4 rounded-md border border-zinc-800 bg-zinc-900 p-3">
                                            <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Sources For This Result</h4>
                                            <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                                @foreach ($match['source_checks'] as $source => $status)
                                                    <div class="rounded-md bg-zinc-950 px-3 py-2">
                                                        <dt class="text-zinc-500">{{ $source }}</dt>
                                                        <dd class="mt-1 text-zinc-100">{{ $status }}</dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        </div>
                                    @endif

                                    @if (! empty($match['links']))
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            @foreach ($match['links'] as $link)
                                                @if (! empty($link['url']))
                                                    <a href="{{ $link['url'] }}" target="_blank" rel="noreferrer" class="rounded-md bg-blue-500/10 px-3 py-2 text-sm font-medium text-blue-300 hover:bg-blue-500/20">
                                                        {{ $link['label'] ?? 'Open source' }}
                                                    </a>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-3 text-zinc-500">No exact matches found.</p>
                    @endif
                </div>

                <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-5 md:col-span-2">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-400">Source Status</h2>

                    @if (! empty($result->source_status))
                        <dl class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($result->source_status as $source => $status)
                                <div class="rounded-md bg-zinc-950 px-3 py-2 text-sm">
                                    <dt class="text-zinc-500">{{ $source }}</dt>
                                    <dd class="mt-1 text-zinc-100">{{ $status }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @else
                        <p class="mt-3 text-zinc-500">No source status recorded.</p>
                    @endif
                </div>

                <div class="rounded-lg border border-zinc-800 bg-zinc-900 p-5 md:col-span-2">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-zinc-400">More Public Source Searches</h2>
                    @include('enrichment.partials.links', ['items' => $result->source_links])
                </div>
            </section>
        @endif
    </main>
</body>
</html>
