<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CompanyLookupService
{
    public function search(string $companyName, string $mailingAddress = ''): array
    {
        $confidenceScorer = app(ConfidenceScorer::class);
        $contactExtractor = app(WebsiteContactExtractor::class);
        $sourceStatus = [];
        $secMatches = $this->searchSecFilings($companyName, $sourceStatus);
        $wikidataMatches = $this->searchWikidata($companyName, $sourceStatus);
        $githubMatches = $this->searchGithubOrganizations($companyName, $sourceStatus);
        $domainMatches = $this->searchLikelyDomains($companyName, $sourceStatus);
        $sourceLinks = $this->sourceLinks($companyName, $mailingAddress);

        $matches = $this->dedupeMatches(array_merge(
            $secMatches,
            $wikidataMatches,
            $githubMatches,
            $domainMatches,
        ));
        $matches = array_map(function (array $match) use ($confidenceScorer): array {
            $match['contacts'] = $match['contacts'] ?? [];
            $match['source_checks'] = $match['source_checks'] ?? $this->sourceChecksFor($match);
            $match['confidence_score'] = $confidenceScorer->scoreMatch($match);

            return $match;
        }, $matches);
        $matches = array_map(function (array $match) use ($contactExtractor): array {
            if (($match['source'] ?? null) === 'Domain records' && ! empty($match['identifiers']['Domain'])) {
                $match['contacts'] = $this->mergeContactData(
                    $match['contacts'] ?? [],
                    $contactExtractor->extract($match['identifiers']['Domain']),
                );
            }

            return $match;
        }, $matches);
        $matches = array_map(function (array $match) use ($confidenceScorer): array {
            $match['confidence_score'] = $confidenceScorer->scoreMatch($match);

            return $match;
        }, $matches);

        usort($matches, fn (array $a, array $b) => ($b['confidence_score'] ?? 0) <=> ($a['confidence_score'] ?? 0));

        return [
            'company_matches' => array_values(array_slice($matches, 0, 5)),
            'source_links' => $sourceLinks,
            'source_status' => $sourceStatus,
            'sec_match_found' => count($secMatches) > 0,
            'registry_match_found' => false,
            'knowledge_graph_match_found' => count($wikidataMatches) > 0,
            'open_source_match_found' => count($githubMatches) > 0,
            'domain_match_found' => count($domainMatches) > 0,
        ];
    }

    private function searchSecFilings(string $companyName, array &$sourceStatus): array
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'CompanyLens contact@example.com'])
                ->get('https://www.sec.gov/files/company_tickers_exchange.json');
        } catch (\Throwable $exception) {
            $this->logLookupFailure('SEC EDGAR', $companyName, $exception);
            $sourceStatus['SEC EDGAR'] = 'unavailable';

            return [];
        }

        if (! $response->successful()) {
            $this->logLookupHttpFailure('SEC EDGAR', $companyName, $response->status());
            $sourceStatus['SEC EDGAR'] = 'unavailable';

            return [];
        }

        $payload = $response->json();
        $fields = $payload['fields'] ?? [];
        $rows = $payload['data'] ?? [];
        $matches = [];

        foreach ($rows as $row) {
            $record = array_combine($fields, $row);
            $title = $record['title'] ?? '';

            if (! $this->looksRelevant($companyName, $title)) {
                continue;
            }

            $cik = str_pad((string) ($record['cik'] ?? ''), 10, '0', STR_PAD_LEFT);

            $matches[] = [
                'name' => $title,
                'source' => 'SEC EDGAR',
                'category' => 'Public company filing',
                'description' => trim(implode(' · ', array_filter([
                    $record['ticker'] ?? null,
                    $record['exchange'] ?? null,
                ]))),
                'identifiers' => [
                    'Ticker' => $record['ticker'] ?? null,
                    'CIK' => $cik,
                    'Exchange' => $record['exchange'] ?? null,
                ],
                'links' => [
                    ['label' => 'SEC company filings', 'url' => 'https://www.sec.gov/edgar/browse/?CIK='.$cik],
                    ['label' => 'SEC submissions JSON', 'url' => 'https://data.sec.gov/submissions/CIK'.$cik.'.json'],
                ],
                'contacts' => [
                    'websites' => [],
                    'addresses' => [],
                    'emails' => [],
                    'phones' => [],
                    'key_contacts' => [],
                    'contact_pages' => [],
                    'notes' => ['No direct public contact fields are exposed in the SEC ticker endpoint.'],
                ],
                'source_checks' => [
                    'SEC EDGAR' => 'matched',
                    'Wikidata' => 'not checked for this candidate',
                    'GitHub' => 'not checked for this candidate',
                    'Domain records' => 'not checked for this candidate',
                ],
            ];

            if (count($matches) >= 8) {
                break;
            }
        }

        $sourceStatus['SEC EDGAR'] = count($matches).' match(es)';

        return $matches;
    }

    private function searchWikidata(string $companyName, array &$sourceStatus): array
    {
        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->get('https://www.wikidata.org/w/api.php', [
                    'action' => 'wbsearchentities',
                    'search' => $companyName,
                    'language' => 'en',
                    'format' => 'json',
                    'limit' => 8,
                ]);
        } catch (\Throwable $exception) {
            $this->logLookupFailure('Wikidata', $companyName, $exception);
            $sourceStatus['Wikidata'] = 'unavailable';

            return [];
        }

        if (! $response->successful()) {
            $this->logLookupHttpFailure('Wikidata', $companyName, $response->status());
            $sourceStatus['Wikidata'] = 'unavailable';

            return [];
        }

        $matches = collect($response->json('search', []))
            ->filter(fn (array $item) => $this->looksRelevant($companyName, $item['label'] ?? ''))
            ->map(function (array $item): array {
                return [
                    'name' => $item['label'] ?? 'Unknown entity',
                    'source' => 'Wikidata',
                    'category' => 'Open knowledge graph',
                    'description' => $item['description'] ?? null,
                    'identifiers' => [
                        'Wikidata ID' => $item['id'] ?? null,
                    ],
                    'links' => [
                        ['label' => 'Wikidata entity', 'url' => $item['concepturi'] ?? null],
                    ],
                    'contacts' => [
                        'websites' => [],
                        'addresses' => [],
                        'emails' => [],
                        'phones' => [],
                        'key_contacts' => [],
                        'contact_pages' => [],
                        'notes' => ['No direct public contact fields were extracted from Wikidata search results.'],
                    ],
                    'source_checks' => [
                        'SEC EDGAR' => 'not checked for this candidate',
                        'Wikidata' => 'matched',
                        'GitHub' => 'not checked for this candidate',
                        'Domain records' => 'not checked for this candidate',
                    ],
                ];
            })
            ->values()
            ->all();

        $sourceStatus['Wikidata'] = count($matches).' match(es)';

        return $matches;
    }

    private function searchGithubOrganizations(string $companyName, array &$sourceStatus): array
    {
        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withHeaders(['User-Agent' => 'CompanyLens'])
                ->get('https://api.github.com/search/users', [
                    'q' => $companyName.' type:org',
                    'per_page' => 10,
                ]);
        } catch (\Throwable $exception) {
            $this->logLookupFailure('GitHub', $companyName, $exception);
            $sourceStatus['GitHub'] = 'unavailable';

            return [];
        }

        if (! $response->successful()) {
            $this->logLookupHttpFailure('GitHub', $companyName, $response->status());
            $sourceStatus['GitHub'] = 'unavailable';

            return [];
        }

        $matches = collect($response->json('items', []))
            ->map(function (array $item): array {
                return [
                    'name' => $item['login'] ?? 'Unknown organization',
                    'source' => 'GitHub',
                    'category' => 'Open source platform',
                    'description' => 'Public GitHub organization',
                    'identifiers' => [
                        'GitHub login' => $item['login'] ?? null,
                    ],
                    'links' => [
                        ['label' => 'GitHub organization', 'url' => $item['html_url'] ?? null],
                    ],
                    'contacts' => [
                        'websites' => [],
                        'addresses' => [],
                        'emails' => [],
                        'phones' => [],
                        'key_contacts' => [],
                        'contact_pages' => [],
                        'notes' => ['GitHub public search does not expose organization email or phone in this result.'],
                    ],
                    'source_checks' => [
                        'SEC EDGAR' => 'not checked for this candidate',
                        'Wikidata' => 'not checked for this candidate',
                        'GitHub' => 'matched',
                        'Domain records' => 'not checked for this candidate',
                    ],
                ];
            })
            ->filter(fn (array $match) => filled(data_get($match, 'links.0.url')))
            ->values()
            ->all();

        $sourceStatus['GitHub'] = count($matches).' match(es)';

        return $matches;
    }

    private function searchLikelyDomains(string $companyName, array &$sourceStatus): array
    {
        $matches = [];
        $slug = $this->domainSlug($companyName);

        if ($slug === '') {
            $sourceStatus['Domain records'] = 'skipped: no valid domain guess';

            return [];
        }

        foreach (['com', 'io', 'ai', 'co', 'dev'] as $tld) {
            $domain = $slug.'.'.$tld;
            $dnsRecords = $this->dnsSignals($domain);
            $rdap = $this->rdapLookup($domain);
            $contacts = $this->domainContacts($domain, $dnsRecords);

            if (! $dnsRecords && ! $rdap['registered']) {
                continue;
            }

            $links = [
                ['label' => 'RDAP lookup', 'url' => 'https://rdap.org/domain/'.$domain],
                ['label' => 'Certificate Transparency', 'url' => 'https://crt.sh/?q='.urlencode('%'.$domain)],
            ];

            $matches[] = [
                'name' => $domain,
                'source' => 'Domain records',
                'category' => 'Likely domain',
                'description' => trim(implode(' · ', array_filter([
                    $dnsRecords ? 'DNS active' : null,
                    $rdap['registered'] ? 'RDAP registered' : null,
                ]))),
                'identifiers' => [
                    'Domain' => $domain,
                    'Registrar' => $rdap['registrar'] ?? null,
                    'Registration date' => $rdap['registration_date'] ?? null,
                    'DNS records' => $dnsRecords ? implode(', ', $dnsRecords) : null,
                ],
                'links' => $links,
                'contacts' => $contacts,
                'source_checks' => [
                    'SEC EDGAR' => 'not checked for this candidate',
                    'Wikidata' => 'not checked for this candidate',
                    'GitHub' => 'not checked for this candidate',
                    'Domain records' => 'matched',
                    'RDAP' => $rdap['registered'] ? 'matched' : 'no registration found',
                    'DNS' => $dnsRecords ? 'matched' : 'no public records found',
                ],
            ];
        }

        $sourceStatus['Domain records'] = count($matches).' match(es)';

        return $matches;
    }

    private function dnsSignals(string $domain): array
    {
        $records = [];

        foreach (['A', 'AAAA', 'MX', 'TXT', 'NS'] as $type) {
            if (@checkdnsrr($domain, $type)) {
                $records[] = $type;
            }
        }

        return $records;
    }

    private function domainContacts(string $domain, array $dnsRecords): array
    {
        $websites = [
            'https://'.$domain,
            'https://'.$domain.'/contact',
            'https://'.$domain.'/contact-us',
        ];

        $notes = [];

        if (in_array('MX', $dnsRecords, true)) {
            $notes[] = 'MX records found, so the domain likely receives email.';
        }

        if (! in_array('MX', $dnsRecords, true)) {
            $notes[] = 'No MX record found during DNS check.';
        }

        return [
            'websites' => $websites,
            'addresses' => [],
            'emails' => [],
            'phones' => [],
            'key_contacts' => [],
            'contact_pages' => [],
            'notes' => $notes,
        ];
    }

    private function rdapLookup(string $domain): array
    {
        try {
            $response = Http::timeout(6)->acceptJson()->get('https://rdap.org/domain/'.$domain);
        } catch (\Throwable $exception) {
            $this->logLookupFailure('RDAP', $domain, $exception);

            return ['registered' => false];
        }

        if (! $response->successful()) {
            return ['registered' => false];
        }

        $events = collect($response->json('events', []));
        $registration = $events->firstWhere('eventAction', 'registration');

        return [
            'registered' => true,
            'registrar' => data_get($response->json(), 'entities.0.vcardArray.1.1.3'),
            'registration_date' => $registration['eventDate'] ?? null,
        ];
    }

    private function sourceLinks(string $companyName, string $mailingAddress = ''): array
    {
        $query = urlencode($companyName);
        $localQuery = urlencode(trim($companyName.' '.$mailingAddress));
        $slug = $this->domainSlug($companyName);
        $quotedQuery = urlencode('"'.$companyName.'"');

        return array_values(array_filter(array_merge([
            ['label' => 'Google search', 'url' => 'https://www.google.com/search?q='.$quotedQuery],
            ['label' => 'Google Maps search', 'url' => 'https://www.google.com/maps/search/'.$localQuery],
            ['label' => 'Bing search', 'url' => 'https://www.bing.com/search?q='.$quotedQuery],
            ['label' => 'DuckDuckGo search', 'url' => 'https://duckduckgo.com/?q='.$quotedQuery],
            ['label' => 'SEC company search', 'url' => 'https://www.sec.gov/edgar/search/#/q='.$query],
            ['label' => 'SEC Form D search', 'url' => 'https://www.sec.gov/edgar/search/#/category=form-cat0&forms=D&q='.$query],
            ['label' => 'Crunchbase preview search', 'url' => 'https://www.crunchbase.com/search/organizations/field/organizations/name/'.$query],
            ['label' => 'Wikidata search', 'url' => 'https://www.wikidata.org/w/index.php?search='.$query],
            ['label' => 'BBB search', 'url' => 'https://www.bbb.org/search?find_text='.$query],
            ['label' => 'Yelp search', 'url' => 'https://www.yelp.com/search?find_desc='.$query],
            ['label' => 'Yellow Pages search', 'url' => 'https://www.yellowpages.com/search?search_terms='.$query],
            ['label' => 'GitHub search', 'url' => 'https://github.com/search?q='.$query.'&type=users'],
            ['label' => 'GitLab search', 'url' => 'https://gitlab.com/search?search='.$query],
            ['label' => 'npm search', 'url' => 'https://www.npmjs.com/search?q='.$query],
            ['label' => 'PyPI search', 'url' => 'https://pypi.org/search/?q='.$query],
            ['label' => 'Docker Hub search', 'url' => 'https://hub.docker.com/search?q='.$query],
            ['label' => 'crates.io search', 'url' => 'https://crates.io/search?q='.$query],
            ['label' => 'Packagist search', 'url' => 'https://packagist.org/search/?q='.$query],
            ['label' => 'X search', 'url' => 'https://x.com/search?q='.$query.'&src=typed_query'],
            ['label' => 'Facebook search', 'url' => 'https://www.facebook.com/search/top?q='.$query],
            ['label' => 'Instagram search', 'url' => 'https://www.instagram.com/explore/search/keyword/?q='.$query],
            ['label' => 'YouTube search', 'url' => 'https://www.youtube.com/results?search_query='.$query],
            ['label' => 'Public LinkedIn search', 'url' => 'https://www.google.com/search?q='.urlencode('site:linkedin.com/company '.$companyName)],
            $slug ? ['label' => 'RDAP .com lookup', 'url' => 'https://rdap.org/domain/'.$slug.'.com'] : null,
            $slug ? ['label' => 'WHOIS.com .com lookup', 'url' => 'https://www.whois.com/whois/'.$slug.'.com'] : null,
            $slug ? ['label' => 'crt.sh certificate search', 'url' => 'https://crt.sh/?q='.urlencode('%'.$slug.'%')] : null,
            $slug ? ['label' => 'Hunter public domain search', 'url' => 'https://hunter.io/search/'.$slug.'.com'] : null,
        ], $this->stateRegistryLinks($companyName))));
    }

    private function stateRegistryLinks(string $companyName): array
    {
        $query = urlencode($companyName);

        return [
            ['label' => 'California business search', 'url' => 'https://bizfileonline.sos.ca.gov/search/business'],
            ['label' => 'Delaware entity search', 'url' => 'https://icis.corp.delaware.gov/ecorp/entitysearch/namesearch.aspx'],
            ['label' => 'Florida Sunbiz search', 'url' => 'https://search.sunbiz.org/Inquiry/CorporationSearch/SearchResults/EntityName/'.$query],
            ['label' => 'New York corporation search', 'url' => 'https://apps.dos.ny.gov/publicInquiry/'],
            ['label' => 'Texas taxable entity search', 'url' => 'https://mycpa.cpa.state.tx.us/coa/'],
            ['label' => 'Washington business search', 'url' => 'https://ccfs.sos.wa.gov/#/BusinessSearch'],
            ['label' => 'Massachusetts corporation search', 'url' => 'https://corp.sec.state.ma.us/CorpWeb/CorpSearch/CorpSearch.aspx'],
            ['label' => 'Illinois corporation search', 'url' => 'https://apps.ilsos.gov/businessentitysearch/'],
        ];
    }

    private function dedupeMatches(array $matches): array
    {
        $seen = [];
        $deduped = [];

        foreach ($matches as $match) {
            $key = Str::of(($match['source'] ?? '').'|'.($match['name'] ?? ''))
                ->lower()
                ->replaceMatches('/[^a-z0-9|]+/', '')
                ->toString();

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $deduped[] = $match;
        }

        return $deduped;
    }

    private function sourceChecksFor(array $match): array
    {
        $source = $match['source'] ?? 'Public source';

        return [
            'SEC EDGAR' => $source === 'SEC EDGAR' ? 'matched' : 'not matched',
            'Wikidata' => $source === 'Wikidata' ? 'matched' : 'not matched',
            'GitHub' => $source === 'GitHub' ? 'matched' : 'not matched',
            'Domain records' => $source === 'Domain records' ? 'matched' : 'not matched',
        ];
    }

    private function mergeContactData(array $base, array $incoming): array
    {
        foreach (['websites', 'addresses', 'emails', 'phones', 'key_contacts', 'contact_pages', 'notes'] as $key) {
            $base[$key] = array_merge($base[$key] ?? [], $incoming[$key] ?? []);
        }

        foreach (['addresses', 'emails', 'phones', 'contact_pages'] as $key) {
            $seen = [];
            $base[$key] = array_values(array_filter($base[$key], function ($item) use (&$seen) {
                $value = is_array($item) ? ($item['value'] ?? '') : $item;
                $key = strtolower((string) $value);

                if ($key === '' || isset($seen[$key])) {
                    return false;
                }

                $seen[$key] = true;

                return true;
            }));
        }

        if (! empty($base['key_contacts'])) {
            $seen = [];
            $base['key_contacts'] = array_values(array_filter($base['key_contacts'], function (array $item) use (&$seen) {
                $key = strtolower(($item['contact_name'] ?? '').'|'.($item['contact_role'] ?? ''));

                if ($key === '|' || isset($seen[$key])) {
                    return false;
                }

                $seen[$key] = true;

                return true;
            }));
        }

        $base['websites'] = array_values(array_unique($base['websites'] ?? []));
        $base['notes'] = array_values(array_unique($base['notes'] ?? []));

        return $base;
    }

    private function looksRelevant(string $query, string $candidate): bool
    {
        $query = Str::of($query)->lower()->replaceMatches('/[^a-z0-9 ]/', ' ')->squish()->toString();
        $candidate = Str::of($candidate)->lower()->replaceMatches('/[^a-z0-9 ]/', ' ')->squish()->toString();

        if ($query === '' || $candidate === '') {
            return false;
        }

        return str_contains($candidate, $query) || str_contains($query, $candidate);
    }

    private function domainSlug(string $companyName): string
    {
        return Str::of($companyName)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '')
            ->substr(0, 40)
            ->toString();
    }

    private function logLookupFailure(string $source, string $query, \Throwable $exception): void
    {
        Log::warning('Company lookup source failed.', [
            'source' => $source,
            'query' => $query,
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);
    }

    private function logLookupHttpFailure(string $source, string $query, int $status): void
    {
        Log::warning('Company lookup source returned an unsuccessful HTTP response.', [
            'source' => $source,
            'query' => $query,
            'status' => $status,
        ]);
    }
}
