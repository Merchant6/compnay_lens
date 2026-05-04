<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnrichmentValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_post_enrich_rejects_domain_input(): void
    {
        $response = $this->from('/')->post('/enrich', [
            'company_name' => 'stripe.com',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors('company_name');
        $this->assertDatabaseCount('enrichment_requests', 0);
    }
}
