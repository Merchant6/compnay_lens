<?php

namespace App\Services;

use InvalidArgumentException;

class CompanyNameNormalizer
{
    public function normalize(string $input): array
    {
        $companyName = trim(preg_replace('/\s+/', ' ', $input) ?? '');

        if ($companyName === '') {
            throw new InvalidArgumentException('Please enter a company name.');
        }

        if (str_contains($companyName, '://') || (str_contains($companyName, '.') && filter_var($companyName, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME))) {
            throw new InvalidArgumentException('Enter a company name, not a domain or URL.');
        }

        if (! preg_match('/^[\pL\pN .,&\'()-]+$/u', $companyName)) {
            throw new InvalidArgumentException('Please enter a valid company name.');
        }

        return [
            'company_name' => $companyName,
            'normalized_query' => mb_strtolower($companyName),
        ];
    }
}
