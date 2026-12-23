<?php
/** Returns the normalized domain, or null if it is not a valid public domain name. */
function normalize_domain(string $input): ?string {
    $domain = rtrim(strtolower(trim($input)), '.');
    $pattern = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$/D';
    if (strlen($domain) > 253 || !preg_match($pattern, $domain)) {
        return null;
    }
    // Reserved suffixes that never name a public domain.
    return preg_match('/\.(local|localhost|internal|test|invalid|arpa)$/', $domain) ? null : $domain;
}
