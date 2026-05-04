<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CompanyLens</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100">
    <main class="flex min-h-screen items-center justify-center px-6 py-12">
        <section class="w-full max-w-xl">
            <div class="mb-8 text-center">
                <h1 class="text-4xl font-semibold tracking-tight text-white sm:text-5xl">CompanyLens</h1>
                <p class="mt-4 text-base leading-7 text-zinc-300">
                    Company lookup from public filings, registries, local listings, domain records, and open source platforms.
                </p>
            </div>

            <form id="enrichment-form" method="POST" action="{{ route('enrichments.store') }}" class="rounded-lg border border-zinc-800 bg-zinc-900/80 p-5 shadow-2xl shadow-black/20">
                @csrf

                <label for="company_name" class="block text-sm font-medium text-zinc-200">Company name</label>
                <div class="mt-2 flex flex-col gap-3">
                    <input
                        id="company_name"
                        name="company_name"
                        type="text"
                        value="{{ old('company_name') }}"
                        placeholder="stripe"
                        class="min-h-12 flex-1 rounded-md border border-zinc-700 bg-zinc-950 px-4 text-base text-white outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-400/30"
                        required
                    >

                    <label for="mailing_address" class="block text-sm font-medium text-zinc-200">Mailing address</label>
                    <input
                        id="mailing_address"
                        name="mailing_address"
                        type="text"
                        value="{{ old('mailing_address') }}"
                        placeholder="123 Main St, Austin, TX 78701"
                        class="min-h-12 flex-1 rounded-md border border-zinc-700 bg-zinc-950 px-4 text-base text-white outline-none transition focus:border-blue-400 focus:ring-2 focus:ring-blue-400/30"
                        required
                    >

                    <button id="submit-button" type="submit" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-md bg-blue-500 px-5 text-sm font-semibold text-white transition hover:bg-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-300 disabled:cursor-not-allowed disabled:bg-zinc-700 disabled:text-zinc-300">
                        <span id="submit-spinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"></span>
                        <span id="submit-label">Enrich Company</span>
                    </button>
                </div>

                @error('company_name')
                    <p class="mt-3 text-sm text-red-300">{{ $message }}</p>
                @enderror

                @error('mailing_address')
                    <p class="mt-3 text-sm text-red-300">{{ $message }}</p>
                @enderror

                <p class="mt-4 text-sm text-zinc-400">Uses public sources only. LinkedIn is not scraped.</p>
            </form>

            <section id="progress-console" class="mt-4 hidden overflow-hidden rounded-lg border border-zinc-800 bg-black shadow-2xl shadow-black/20">
                <div class="flex items-center justify-between border-b border-zinc-800 bg-zinc-900 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <span class="h-3 w-3 rounded-full bg-red-400"></span>
                        <span class="h-3 w-3 rounded-full bg-amber-300"></span>
                        <span class="h-3 w-3 rounded-full bg-emerald-400"></span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-zinc-400">
                        <span class="h-3 w-3 animate-spin rounded-full border-2 border-zinc-600 border-t-blue-300"></span>
                        <span>Searching public sources</span>
                    </div>
                </div>

                <div id="progress-lines" class="max-h-72 space-y-1 overflow-y-auto p-4 font-mono text-sm leading-6 text-zinc-300"></div>
            </section>
        </section>
    </main>

    <script>
        const form = document.getElementById('enrichment-form');
        const input = document.getElementById('company_name');
        const button = document.getElementById('submit-button');
        const label = document.getElementById('submit-label');
        const spinner = document.getElementById('submit-spinner');
        const consoleBox = document.getElementById('progress-console');
        const lines = document.getElementById('progress-lines');

        const sources = [
            'Validating company name',
            'Using mailing address to narrow public-source searches',
            'Searching SEC EDGAR company data',
            'Checking SEC Form D startup filing search',
            'Searching Wikidata',
            'Searching GitHub public organizations',
            'Checking likely domain records with DNS and RDAP',
            'Preparing WHOIS and certificate transparency links',
            'Extracting owner, finance, billing, and office-manager signals',
            'Preparing Google, Maps, BBB, Yelp, Yellow Pages, Crunchbase, Hunter, and public social search links',
            'Saving discovery results'
        ];

        function appendLine(text, tone = 'muted') {
            const line = document.createElement('div');
            const color = tone === 'active' ? 'text-blue-300' : tone === 'done' ? 'text-emerald-300' : 'text-zinc-400';
            line.className = color;
            line.textContent = text;
            lines.appendChild(line);
            lines.scrollTop = lines.scrollHeight;
        }

        form.addEventListener('submit', () => {
            const company = input.value.trim() || 'company';
            consoleBox.classList.remove('hidden');
            lines.innerHTML = '';
            button.disabled = true;
            spinner.classList.remove('hidden');
            label.textContent = 'Enriching...';

            appendLine(`> companylens enrich "${company}"`, 'active');
            appendLine('> Starting public-source discovery...');

            sources.forEach((source, index) => {
                window.setTimeout(() => {
                    appendLine(`✓ searched: ${source}`, index < 2 ? 'done' : 'muted');

                    const next = sources[index + 1];
                    if (next) {
                        appendLine(`→ currently searching: ${next}`, 'active');
                    } else {
                        appendLine('→ waiting for server response...', 'active');
                    }
                }, 350 + (index * 650));
            });
        });
    </script>
</body>
</html>
