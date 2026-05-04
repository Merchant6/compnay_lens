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

    public function test_it_extracts_key_contacts_from_role_proximity(): void
    {
        $contacts = (new WebsiteContactExtractor())->extractKeyContactsFromText(
            'Jane Smith, Owner. Email jane@example.com for billing.',
            ['emails' => [['value' => 'jane@example.com', 'source_url' => 'https://example.com/contact', 'confidence' => 90]]],
        );

        $this->assertSame('Jane Smith', $contacts[0]['contact_name']);
        $this->assertSame('Owner', $contacts[0]['contact_role']);
        $this->assertSame('jane@example.com', $contacts[0]['contact_email_or_phone']);
        $this->assertFalse($contacts[0]['needs_human_review']);
    }
}
