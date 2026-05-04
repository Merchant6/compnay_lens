<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebsiteContactExtractor
{
    private const PATHS = ['/', '/contact', '/contact-us', '/about', '/about-us', '/support', '/help'];

    public function extract(string $domain): array
    {
        $contacts = [
            'websites' => ['https://'.$domain],
            'addresses' => [],
            'emails' => [],
            'phones' => [],
            'contact_pages' => [],
            'notes' => [],
        ];

        foreach (self::PATHS as $path) {
            $url = 'https://'.$domain.$path;
            $html = $this->fetchHtml($url);

            if (! $html) {
                continue;
            }

            if ($path !== '/') {
                $contacts['contact_pages'][] = $this->contactItem($url, $url, 'known_path', 80);
            }

            $pageContacts = $this->parseHtml($html, $url);
            $contacts = $this->mergeContacts($contacts, $pageContacts);
        }

        if (empty($contacts['emails']) && empty($contacts['phones']) && empty($contacts['addresses'])) {
            $contacts['notes'][] = 'No email, phone, or address was found on the checked public pages.';
        }

        return $contacts;
    }

    private function fetchHtml(string $url): ?string
    {
        try {
            $response = Http::timeout(6)
                ->connectTimeout(4)
                ->withHeaders(['User-Agent' => 'CompanyLens/1.0'])
                ->get($url);
        } catch (\Throwable $exception) {
            Log::warning('Website contact page fetch failed.', [
                'url' => $url,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful() || ! str_contains(strtolower($response->header('Content-Type', 'text/html')), 'text/html')) {
            return null;
        }

        return $response->body();
    }

    private function parseHtml(string $html, string $url): array
    {
        $document = new DOMDocument();

        libxml_use_internal_errors(true);
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $xpath = new DOMXPath($document);

        foreach ($xpath->query('//script[not(@type="application/ld+json")]|//style|//noscript|//svg') as $node) {
            $node->parentNode?->removeChild($node);
        }

        $text = $this->cleanText($document->textContent ?? '');
        $contacts = [
            'websites' => [],
            'addresses' => $this->extractJsonLdAddresses($xpath, $url),
            'emails' => $this->extractEmails($xpath, $text, $url),
            'phones' => $this->extractPhones($xpath, $text, $url),
            'contact_pages' => $this->extractContactLinks($xpath, $url),
            'notes' => [],
        ];

        $contacts['addresses'] = array_merge($contacts['addresses'], $this->extractVisibleAddresses($text, $url));

        return $contacts;
    }

    private function extractEmails(DOMXPath $xpath, string $text, string $url): array
    {
        $items = [];

        foreach ($xpath->query('//a[starts-with(translate(@href, "MAILTO", "mailto"), "mailto:")]/@href') as $node) {
            $email = strtolower(trim(preg_replace('/^mailto:/i', '', explode('?', $node->nodeValue)[0])));

            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $items[] = $this->contactItem($email, $url, 'mailto', 95);
            }
        }

        preg_match_all('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $matches);

        foreach ($matches[0] ?? [] as $email) {
            $email = strtolower($email);

            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $items[] = $this->contactItem($email, $url, 'visible_text', str_contains($url, 'contact') ? 90 : 75);
            }
        }

        return $items;
    }

    private function extractPhones(DOMXPath $xpath, string $text, string $url): array
    {
        $items = [];

        foreach ($xpath->query('//a[starts-with(translate(@href, "TEL", "tel"), "tel:")]/@href') as $node) {
            $phone = trim(preg_replace('/^tel:/i', '', $node->nodeValue));

            if ($phone !== '') {
                $items[] = $this->contactItem($phone, $url, 'tel', 95);
            }
        }

        preg_match_all($this->phonePattern(), $text, $matches);

        foreach ($matches[0] ?? [] as $phone) {
            $phone = trim($phone);

            if ($phone !== '') {
                $items[] = $this->contactItem($phone, $url, 'visible_text', str_contains($url, 'contact') ? 85 : 65);
            }
        }

        return $items;
    }

    public function extractPhonesFromText(string $text, string $url = 'https://example.com/contact'): array
    {
        $document = new DOMDocument();
        $xpath = new DOMXPath($document);

        return $this->extractPhones($xpath, $text, $url);
    }

    private function phonePattern(): string
    {
        return '/(?<!\d)(?:\+?1[\s.-]?)?(?:\(\d{3}\)|\d{3})[\s.-]?\d{3}[\s.-]?\d{4}(?:\s*(?:x|ext\.?|extension)\s*\d{1,6})?(?!\d)|(?<!\d)\+\d{1,3}[\s.-]?\d{1,4}[\s.-]?\d{3,4}[\s.-]?\d{3,4}(?!\d)/i';
    }

    private function extractJsonLdAddresses(DOMXPath $xpath, string $url): array
    {
        $items = [];

        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            $decoded = json_decode(trim($node->textContent), true);

            if (! is_array($decoded)) {
                continue;
            }

            foreach ($this->findAddressNodes($decoded) as $address) {
                $value = $this->formatAddress($address);

                if ($value !== '') {
                    $items[] = $this->contactItem($value, $url, 'json_ld', 95);
                }
            }
        }

        return $items;
    }

    private function findAddressNodes(array $data): array
    {
        $nodes = [];

        if (($data['@type'] ?? null) === 'PostalAddress' || isset($data['streetAddress'])) {
            $nodes[] = $data;
        }

        if (isset($data['address']) && is_array($data['address'])) {
            $nodes = array_merge($nodes, $this->findAddressNodes($data['address']));
        }

        foreach ($data as $value) {
            if (is_array($value)) {
                $nodes = array_merge($nodes, $this->findAddressNodes($value));
            }
        }

        return $nodes;
    }

    private function extractVisibleAddresses(string $text, string $url): array
    {
        $items = [];
        preg_match_all('/\b\d{1,6}\s+[A-Za-z0-9 .\'-]{3,80}\s+(?:Street|St|Road|Rd|Avenue|Ave|Boulevard|Blvd|Drive|Dr|Lane|Ln|Way|Court|Ct|Suite|Ste|Floor|Fl)\b[^,\n]{0,80}(?:,\s*[A-Za-z .\'-]{2,40}){0,3}\s*(?:\d{5}(?:-\d{4})?)?/i', $text, $matches);

        foreach ($matches[0] ?? [] as $address) {
            $address = $this->cleanText($address);

            if (mb_strlen($address) >= 12) {
                $items[] = $this->contactItem($address, $url, 'visible_text', str_contains($url, 'contact') ? 75 : 55);
            }
        }

        return $items;
    }

    private function extractContactLinks(DOMXPath $xpath, string $url): array
    {
        $items = [];
        $base = parse_url($url, PHP_URL_SCHEME).'://'.parse_url($url, PHP_URL_HOST);

        foreach ($xpath->query('//a[@href]/@href') as $node) {
            $href = trim($node->nodeValue);

            if (! preg_match('/contact|support|help|location|office/i', $href)) {
                continue;
            }

            $absolute = str_starts_with($href, 'http') ? $href : $base.'/'.ltrim($href, '/');
            $items[] = $this->contactItem($absolute, $url, 'header_footer_link', 75);
        }

        return $items;
    }

    private function contactItem(string $value, string $sourceUrl, string $method, int $confidence): array
    {
        return [
            'value' => $value,
            'source_url' => $sourceUrl,
            'method' => $method,
            'confidence' => $confidence,
        ];
    }

    private function mergeContacts(array $base, array $incoming): array
    {
        foreach (['websites', 'addresses', 'emails', 'phones', 'contact_pages', 'notes'] as $key) {
            $base[$key] = array_merge($base[$key] ?? [], $incoming[$key] ?? []);
        }

        foreach (['addresses', 'emails', 'phones', 'contact_pages'] as $key) {
            $base[$key] = $this->uniqueContactItems($base[$key]);
        }

        $base['websites'] = array_values(array_unique($base['websites']));
        $base['notes'] = array_values(array_unique($base['notes']));

        return $base;
    }

    private function uniqueContactItems(array $items): array
    {
        $seen = [];
        $unique = [];

        foreach ($items as $item) {
            $key = strtolower($item['value'] ?? '');

            if ($key === '' || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $item;
        }

        return array_values(array_slice($unique, 0, 6));
    }

    private function formatAddress(array $address): string
    {
        return $this->cleanText(implode(', ', array_filter([
            $address['streetAddress'] ?? null,
            $address['addressLocality'] ?? null,
            $address['addressRegion'] ?? null,
            $address['postalCode'] ?? null,
            $address['addressCountry'] ?? null,
        ])));
    }

    private function cleanText(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text ?? '');
    }
}
