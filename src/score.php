<?php
// Statuses: pass, warn (partial points), fail, na (does not apply), unknown (lookup failed).
// max is always the rubric weight. na and unknown have counted=false and are left out of the denominator.
function check(string $name, string $status, int $points, int $max, string $advice): array {
    $counted = $status !== 'na' && $status !== 'unknown';
    return ['name' => $name, 'status' => $status, 'points' => $points, 'max' => $max, 'counted' => $counted,
        'advice' => $status === 'pass' ? '' : $advice];
}

/** A yes/no check that becomes unknown when its lookup failed. */
function simple_check(string $name, bool $ok, bool $passed, int $max, string $advice): array {
    if (!$ok) {
        return check($name, 'unknown', 0, $max, 'The lookup failed. Scan again later.');
    }
    return check($name, $passed ? 'pass' : 'fail', $passed ? $max : 0, $max, $advice);
}

function starting_with(array $result, string $prefix): array {
    return array_values(array_filter(array_column($result['records'], 'value'),
        fn($value) => stripos($value, $prefix) === 0));
}

function score_dmarc(array $result): array {
    $policies = starting_with($result, 'v=DMARC1');
    $enforced = count($policies) === 1 && preg_match('/;\s*p\s*=\s*(reject|quarantine)/i', $policies[0]);
    if ($result['ok'] && count($policies) === 1 && !$enforced) {
        return check('DMARC', 'warn', 10, 20, 'Move the policy to p=quarantine or p=reject.');
    }
    return simple_check('DMARC', $result['ok'], (bool) $enforced, 20, 'Publish one DMARC record at _dmarc.');
}

function score_mx(array $mx): array {
    $values = array_column($mx['records'], 'value');
    // No MX, or a "null MX", is treated as a domain that does not receive email.
    if ($mx['ok'] && (!$values || $values === ['0 .'])) {
        return check('MX records', 'na', 0, 10, 'No mail service. A null MX (0 .) states this explicitly.');
    }
    return simple_check('MX records', $mx['ok'], true, 10, '');
}

function score_ttl(array $dns, array $ttls): array {
    $allAnswered = !in_array(false, array_column(array_intersect_key($dns, array_flip(['A', 'AAAA', 'MX', 'NS', 'TXT'])), 'ok'), true);
    if (!$ttls && $allAnswered) {
        return check('TTL values', 'na', 0, 5, 'There are no records with a TTL to check.');
    }
    return simple_check('TTL values', (bool) $ttls, $ttls && min($ttls) >= 60, 5, 'Some TTLs are under 60 seconds. Scan again to confirm.');
}

function run_checks(array $dns): array {
    $spf = starting_with($dns['TXT'], 'v=spf1');
    $ttls = [];
    foreach (['A', 'AAAA', 'MX', 'NS', 'TXT'] as $type) {
        $ttls = array_merge($ttls, array_column($dns[$type]['records'], 'ttl'));
    }
    $ptr = $dns['PTR'];
    $own = array_intersect_key($dns, array_flip(['A', 'AAAA', 'MX', 'TXT', 'CNAME', 'SOA']));
    return [
        simple_check('SPF', $dns['TXT']['ok'], count($spf) === 1 && !preg_match('/(\s|\+)all\b/', $spf[0]), 20, 'Publish exactly one SPF record that does not end in +all.'),
        score_dmarc($dns['DMARC']),
        simple_check('DNSSEC', (bool) array_filter(array_column($own, 'ok')), in_array(true, array_column($own, 'secure'), true), 15, 'Enable DNSSEC with your DNS provider and registrar.'),
        simple_check('CAA', $dns['CAA']['ok'], (bool) $dns['CAA']['records'], 10, 'Add CAA records naming your certificate authorities.'),
        simple_check('Name server redundancy', $dns['NS']['ok'], count($dns['NS']['records']) >= 2, 10, 'Use at least two name servers.'),
        score_mx($dns['MX']),
        // Resolvers report the remaining cache time, so the threshold is deliberately low.
        score_ttl($dns, $ttls),
        simple_check('IPv6', $dns['AAAA']['ok'], (bool) $dns['AAAA']['records'], 5, 'Add an AAAA record if your host supports IPv6.'),
        $ptr === null ? check('Reverse DNS', 'na', 0, 5, 'There is no IPv4 address to check.')
            : simple_check('Reverse DNS', $ptr['ok'], (bool) $ptr['records'], 5, 'Ask your host to set a PTR record.'),
    ];
}

function applicable_points(array $checks): int {
    return array_sum(array_column(array_filter($checks, fn($check) => $check['counted']), 'max'));
}

function total_score(array $checks): ?int {
    $max = applicable_points($checks);
    return $max ? (int) round(100 * array_sum(array_column($checks, 'points')) / $max) : null;
}
