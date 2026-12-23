<?php
// DNS-over-HTTPS is used because PHP's dns_get_record() has no timeout
// and cannot report DNSSEC validation.
const RECORD_TYPES = ['A' => 1, 'AAAA' => 28, 'MX' => 15, 'NS' => 2, 'TXT' => 16, 'CNAME' => 5, 'SOA' => 6, 'CAA' => 257, 'PTR' => 12];

/** ok=false means the lookup failed, which differs from "no records". */
function query_dns(string $name, string $type): array {
    $url = 'https://dns.google/resolve?' . http_build_query(['name' => $name, 'type' => $type]);
    $context = stream_context_create(['http' => ['timeout' => 4]]);
    $body = @file_get_contents($url, false, $context);
    $data = $body === false ? null : json_decode($body, true);
    // 0 = answered, 3 = name does not exist.
    if (!is_array($data) || !in_array($data['Status'] ?? -1, [0, 3], true)) {
        return ['ok' => false, 'exists' => true, 'secure' => false, 'records' => []];
    }
    $records = [];
    foreach ($data['Answer'] ?? [] as $answer) {
        if ($answer['type'] === RECORD_TYPES[$type]) {
            $records[] = ['value' => str_replace("\0", '', trim($answer['data'], '"')), 'ttl' => (int) $answer['TTL']];
        }
    }
    return ['ok' => true, 'exists' => $data['Status'] === 0, 'secure' => !empty($data['AD']), 'records' => $records];
}

/** NS and CAA are inherited, so try parent names until records are found. */
function query_inherited(string $domain, string $type): array {
    do {
        $result = query_dns($domain, $type);
        $domain = substr($domain, strpos($domain, '.') + 1);
    } while ($result['ok'] && !$result['records'] && strpos($domain, '.') !== false);
    return $result;
}
