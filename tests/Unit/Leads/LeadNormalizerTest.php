<?php

declare(strict_types=1);

use App\Modules\Leads\Services\LeadDataNormalizer;

it('normalizes phone numbers with different formats to E.164', function (): void {
    $normalizer = new LeadDataNormalizer;

    expect($normalizer->normalizePhone('+34 600-11-22-33'))->toBe('+34600112233')
        ->and($normalizer->normalizePhone('0034 (600) 112.233'))->toBe('+34600112233')
        ->and($normalizer->normalizePhone('600 112 233'))->toBe('+34600112233')
        ->and($normalizer->normalizePhone('+1 (415) 555-0199'))->toBe('+14155550199');
});

it('normalizes website URLs to root domain without scheme, www, or paths', function (): void {
    $normalizer = new LeadDataNormalizer;

    expect($normalizer->normalizeWebsiteDomain('https://www.AcmeCorp.es/contacto?utm=1'))->toBe('acmecorp.es')
        ->and($normalizer->normalizeWebsiteDomain('http://acmecorp.es/sobre-nosotros'))->toBe('acmecorp.es')
        ->and($normalizer->normalizeWebsiteDomain('www.acmecorp.es'))->toBe('acmecorp.es')
        ->and($normalizer->normalizeWebsiteDomain('acmecorp.es'))->toBe('acmecorp.es');
});

it('normalizes company names stripping accents, legal suffixes, and extra spaces', function (): void {
    $normalizer = new LeadDataNormalizer;

    expect($normalizer->normalizeCompanyName('  Ácmé   Soluciones, S.L.  '))->toBe('acme soluciones')
        ->and($normalizer->normalizeCompanyName('ACME SOLUCIONES S.L.U.'))->toBe('acme soluciones')
        ->and($normalizer->normalizeCompanyName('Acme Soluciones S.A.'))->toBe('acme soluciones')
        ->and($normalizer->normalizeCompanyName('Global Tech Inc.'))->toBe('global tech');
});

it('extracts corporate email domain and ignores free email providers', function (): void {
    $normalizer = new LeadDataNormalizer;

    expect($normalizer->extractCorporateEmailDomain('ceo@acmecorp.es'))->toBe('acmecorp.es')
        ->and($normalizer->extractCorporateEmailDomain('personal@gmail.com'))->toBeNull()
        ->and($normalizer->extractCorporateEmailDomain('user@hotmail.es'))->toBeNull();
});

