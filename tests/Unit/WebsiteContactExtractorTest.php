<?php

namespace Tests\Unit;

use App\Services\WebsiteContactExtractor;
use PHPUnit\Framework\TestCase;

class WebsiteContactExtractorTest extends TestCase
{
    public function test_it_extracts_parenthesized_us_phone_numbers(): void
    {
        $phones = (new WebsiteContactExtractor())->extractPhonesFromText('Call us at (832) 915-0923 today.');

        $this->assertSame('(832) 915-0923', $phones[0]['value']);
        $this->assertSame('visible_text', $phones[0]['method']);
    }
}
