<?php

namespace Tests\Unit;

use App\Services\CompanyNameNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CompanyNameNormalizerTest extends TestCase
{
    public function test_it_accepts_single_word_company_names(): void
    {
        $result = (new CompanyNameNormalizer())->normalize(' HakSec ');

        $this->assertSame('HakSec', $result['company_name']);
        $this->assertSame('haksec', $result['normalized_query']);
    }

    public function test_it_rejects_domain_input(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new CompanyNameNormalizer())->normalize('haksec.io');
    }

    public function test_it_rejects_url_input(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new CompanyNameNormalizer())->normalize('https://stripe.com');
    }
}
