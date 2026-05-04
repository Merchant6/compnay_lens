<?php

namespace App\Services;

class ConfidenceScorer
{
    public function score(array $signals): int
    {
        $score = 0;

        if (! empty($signals['company_matches'])) {
            $score += 40;
        }

        if ($signals['sec_match_found'] ?? false) {
            $score += 20;
        }

        if ($signals['registry_match_found'] ?? false) {
            $score += 20;
        }

        if ($signals['knowledge_graph_match_found'] ?? false) {
            $score += 10;
        }

        if ($signals['open_source_match_found'] ?? false) {
            $score += 10;
        }

        if ($signals['domain_match_found'] ?? false) {
            $score += 10;
        }

        if (! empty($signals['source_links'])) {
            $score += 10;
        }

        return min($score, 100);
    }

    public function scoreMatch(array $match): int
    {
        $score = 20;
        $source = $match['source'] ?? '';
        $identifiers = array_filter($match['identifiers'] ?? []);
        $links = array_filter($match['links'] ?? [], fn (array $link) => ! empty($link['url']));
        $contacts = $match['contacts'] ?? [];

        $score += match ($source) {
            'SEC EDGAR' => 45,
            'Domain records' => 30,
            'Wikidata' => 25,
            'GitHub' => 20,
            default => 10,
        };

        if (! empty($identifiers)) {
            $score += min(20, count($identifiers) * 5);
        }

        if (! empty($links)) {
            $score += min(15, count($links) * 5);
        }

        if (! empty($contacts['key_contacts'])) {
            $score += 15;
        } elseif (! empty($contacts['addresses']) || ! empty($contacts['emails']) || ! empty($contacts['phones'])) {
            $score += 10;
        } elseif (! empty($contacts['contact_pages'])) {
            $score += 5;
        }

        return min($score, 100);
    }
}
