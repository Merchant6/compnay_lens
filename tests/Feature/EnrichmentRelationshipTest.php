<?php

namespace Tests\Feature;

use App\Models\EnrichmentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrichmentRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_enrichment_request_has_one_result(): void
    {
        $request = EnrichmentRequest::create([
            'input_company_name' => 'stripe',
            'input_mailing_address' => '123 Main St, Austin, TX 78701',
            'normalized_query' => 'stripe',
            'status' => 'completed',
        ]);

        $result = $request->result()->create([
            'company_name' => 'stripe',
            'company_matches' => [
                ['name' => 'Stripe, Inc.', 'source' => 'SEC filings'],
            ],
        ]);

        $this->assertTrue($request->result->is($result));
        $this->assertTrue($result->enrichmentRequest->is($request));
    }
}
