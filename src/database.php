<?php
/** Reads config/database.php (kept out of Git and outside the web root). */
function connect_database(): PDO {
    $file = __DIR__ . '/../config/database.php';
    if (!is_file($file)) {
        throw new RuntimeException('config/database.php is missing.');
    }
    $config = require $file;
    return new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
}

function run_query(PDO $db, string $sql, array $values = []): PDOStatement {
    $statement = $db->prepare($sql);
    $statement->execute($values);
    return $statement;
}

function save_report(PDO $db, array $report): int {
    $failed = array_keys(array_filter($report['dns'], fn($result) => $result !== null && !$result['ok']));
    $db->beginTransaction();
    // The no-op update lets RETURNING give the id of an existing domain.
    $domainId = run_query($db, 'INSERT INTO domain (name, first_checked) VALUES (?, ?)
        ON CONFLICT (name) DO UPDATE SET name = EXCLUDED.name RETURNING id',
        [$report['domain'], $report['date']])->fetchColumn();
    $id = (int) run_query($db, 'INSERT INTO lookup (domain_id, looked_up_at, score, status, error_summary)
        VALUES (?, ?, ?, ?, ?) RETURNING id', [$domainId, $report['date'], $report['score'],
        $failed ? 'partial' : 'complete', $failed ? 'Could not retrieve: ' . implode(', ', $failed) : null])->fetchColumn();
    foreach ($report['dns'] as $type => $result) {
        if ($result === null) {
            continue;
        }
        run_query($db, 'INSERT INTO lookup_query (lookup_id, record_type, succeeded) VALUES (?, ?, ?)',
            [$id, $type, $result['ok'] ? 'true' : 'false']);
        foreach ($result['records'] as $record) {
            run_query($db, 'INSERT INTO dns_record (lookup_id, record_type, value, ttl) VALUES (?, ?, ?, ?)',
                [$id, $type, $record['value'], $record['ttl']]);
        }
    }
    foreach ($report['checks'] as $check) {
        $isExcluded = !$check['counted'];
        run_query($db, 'INSERT INTO security_check (lookup_id, name, status, points, max_points, counted, details, recommendation)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$id, $check['name'], $check['status'], $check['points'], $check['max'], $isExcluded ? 'false' : 'true',
            $isExcluded ? $check['advice'] : '', $isExcluded ? '' : $check['advice']]);
    }
    $db->commit();
    return $id;
}

const DATE_SQL = "to_char(l.looked_up_at AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI \"UTC\"') AS date";

function list_lookups(PDO $db): array {
    return run_query($db, 'SELECT l.id, d.name AS domain, l.score, l.status, ' . DATE_SQL . ',
        (SELECT COALESCE(SUM(points), 0) FROM security_check c WHERE c.lookup_id = l.id) AS points,
        (SELECT COALESCE(SUM(max_points), 0) FROM security_check c WHERE c.lookup_id = l.id AND c.counted) AS applicable,
        (SELECT COUNT(*) FROM security_check c WHERE c.lookup_id = l.id AND NOT c.counted) AS excluded
        FROM lookup l JOIN domain d ON d.id = l.domain_id ORDER BY l.looked_up_at DESC, l.id DESC LIMIT 100')->fetchAll();
}

/** Rebuilds the report from stored rows only; no DNS queries are made. */
function load_report(PDO $db, int $id): ?array {
    $report = run_query($db, 'SELECT l.id, d.name AS domain, l.score, ' . DATE_SQL . '
        FROM lookup l JOIN domain d ON d.id = l.domain_id WHERE l.id = ?', [$id])->fetch();
    if (!$report) {
        return null;
    }
    $report['checks'] = run_query($db, "SELECT name, status, points, max_points AS max, counted, details || recommendation AS advice
        FROM security_check WHERE lookup_id = ? ORDER BY id", [$id])->fetchAll();
    $report['applicable'] = array_sum(array_column(array_filter($report['checks'], fn($check) => $check['counted']), 'max'));
    $report['dns'] = [];
    foreach (run_query($db, 'SELECT record_type, succeeded FROM lookup_query WHERE lookup_id = ? ORDER BY id', [$id]) as $row) {
        $report['dns'][$row['record_type']] = ['ok' => (bool) $row['succeeded'], 'records' => []];
    }
    foreach (run_query($db, 'SELECT record_type, value, ttl FROM dns_record WHERE lookup_id = ? ORDER BY id', [$id]) as $row) {
        $report['dns'][$row['record_type']]['records'][] = ['value' => $row['value'], 'ttl' => $row['ttl']];
    }
    return $report;
}
