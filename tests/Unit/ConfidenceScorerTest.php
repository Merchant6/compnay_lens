<?php

namespace Tests\Unit;

use App\Services\ConfidenceScorer;
use PHPUnit\Framework\TestCase;

class ConfidenceScorerTest extends TestCase
{
    public function test_it_scores_available_enrichment_signals(): void
    {
        $score = (new ConfidenceScorer())->score([
            'company_matches' => [['name' => 'Stripe, Inc.']],
            'sec_match_found' => true,
            'registry_match_found' => true,
            'knowledge_graph_match_found' => true,
            'open_source_match_found' => true,
            'domain_match_found' => true,
            'source_links' => [['label' => 'X search', 'url' => 'https://x.com/search?q=stripe']],
        ]);

        $this->assertSame(100, $score);
    }

    public function test_it_returns_zero_without_signals(): void
    {
        $this->assertSame(0, (new ConfidenceScorer())->score([]));
    }

    public function test_it_scores_individual_matches(): void
    {
        $score = (new ConfidenceScorer())->scoreMatch([
            'source' => 'SEC EDGAR',
            'identifiers' => [
                'Ticker' => 'XYZ',
                'CIK' => '0000000001',
            ],
            'links' => [
                ['url' => 'https://www.sec.gov/edgar/browse/?CIK=0000000001'],
            ],
            'contacts' => [
                'notes' => ['No direct public contact fields are exposed in the SEC ticker endpoint.'],
            ],
        ]);

        $this->assertSame(80, $score);
    }
}
