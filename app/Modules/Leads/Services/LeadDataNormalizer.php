<?php

declare(strict_types=1);

namespace App\Modules\Leads\Services;

use Illuminate\Support\Str;

final class LeadDataNormalizer
{
    /**
     * @var list<string>
     */
    private const FREE_EMAIL_DOMAINS = [
        'gmail.com',
        'googlemail.com',
        'hotmail.com',
        'hotmail.es',
        'outlook.com',
        'outlook.es',
        'live.com',
        'yahoo.com',
        'yahoo.es',
        'icloud.com',
        'me.com',
        'protonmail.com',
        'proton.me',
        'aol.com',
    ];

    /**
     * @var list<string>
     */
    private const LEGAL_SUFFIXES = [
        's\.l\.u\.?',
        's\.l\.l\.?',
        's\.l\.p\.?',
        's\.l\.?',
        's\.a\.u\.?',
        's\.a\.?',
        's\.c\.p\.?',
        's\.c\.?',
        's\.coop\.?',
        'slu',
        'sll',
        'slp',
        'sl',
        'sau',
        'sa',
        'sociedad limitada unipersonal',
        'sociedad limitada',
        'sociedad anonima',
        'llc',
        'l\.l\.c\.?',
        'inc\.?',
        'ltd\.?',
        'limited',
        'corp\.?',
        'corporation',
        'gmbh',
        'sas',
        'sarl',
        'plc',
    ];

    public function normalizeEmail(?string $email): ?string
    {
        if ($email === null) {
            return null;
        }

        $trimmed = mb_strtolower(trim($email));

        return $trimmed !== '' ? $trimmed : null;
    }

    public function extractCorporateEmailDomain(?string $email): ?string
    {
        $normalized = $this->normalizeEmail($email);

        if ($normalized === null || ! str_contains($normalized, '@')) {
            return null;
        }

        $domain = Str::after($normalized, '@');

        if ($domain === '' || in_array($domain, self::FREE_EMAIL_DOMAINS, true)) {
            return null;
        }

        return $domain;
    }

    public function normalizeWebsiteDomain(?string $website): ?string
    {
        if ($website === null) {
            return null;
        }

        $trimmed = trim($website);
        if ($trimmed === '') {
            return null;
        }

        if (! preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://'.$trimmed;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = mb_strtolower(rtrim($host, '.'));
        $host = (string) preg_replace('/^(www|m)\./', '', $host);

        return $host !== '' ? $host : null;
    }

    public function normalizePhone(?string $phone, string $defaultCountryCode = '+34'): ?string
    {
        if ($phone === null) {
            return null;
        }

        $cleaned = trim($phone);
        if ($cleaned === '') {
            return null;
        }

        // Strip formatting characters, keep leading + and digits
        $cleaned = (string) preg_replace('/[^\d+]/', '', $cleaned);

        if ($cleaned === '' || $cleaned === '+') {
            return null;
        }

        // Convert international 00 prefix to +
        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+'.substr($cleaned, 2);
        }

        if (str_starts_with($cleaned, '+')) {
            $digits = preg_replace('/\D/', '', $cleaned);

            return $digits !== '' ? '+'.$digits : null;
        }

        // No country prefix: strip any accidental non-digits and prepend default country code
        $digits = (string) preg_replace('/\D/', '', $cleaned);
        if ($digits === '') {
            return null;
        }

        $prefix = str_starts_with($defaultCountryCode, '+') ? $defaultCountryCode : '+'.$defaultCountryCode;

        return $prefix.$digits;
    }

    public function normalizeCompanyName(?string $companyName): ?string
    {
        if ($companyName === null) {
            return null;
        }

        $ascii = mb_strtolower(Str::ascii(trim($companyName)));
        if ($ascii === '') {
            return null;
        }

        // Remove legal entity suffixes at word boundaries (typically trailing)
        $pattern = '/(?:^|[\s,.-]+)(?:'.implode('|', self::LEGAL_SUFFIXES).')(?=$|[\s,.-]+)/i';
        $withoutSuffix = (string) preg_replace($pattern, ' ', $ascii);

        // Replace punctuation/symbols with spaces and collapse whitespace
        $cleaned = (string) preg_replace('/[^a-z0-9\s]/', ' ', $withoutSuffix);
        $cleaned = trim((string) preg_replace('/\s+/', ' ', $cleaned));

        return $cleaned !== '' ? $cleaned : null;
    }
}

