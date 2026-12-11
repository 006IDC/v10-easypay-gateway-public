<?php
// Read-only triage of historical payment intents. Requires a read-only DB account.
if ($argc !== 3 || $argv[1] !== '--config') {
    fwrite(STDERR, "Usage: php tools/historical_readonly_check.php --config /secure/read-only.ini\n");
    exit(2);
}
$config = parse_ini_file($argv[2], false, INI_SCANNER_RAW);
if (!is_array($config) || empty($config['dsn']) || !isset($config['user'], $config['password'])) {
    fwrite(STDERR, "Config requires dsn, user, password and optional prefix\n");
    exit(2);
}
$prefix = (string) ($config['prefix'] ?? '');
if (!preg_match('/^[A-Za-z0-9_]*$/', $prefix)) {
    fwrite(STDERR, "Invalid table prefix\n");
    exit(2);
}
try {
    $db = new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $db->exec('SET SESSION TRANSACTION READ ONLY');
    } elseif ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $db->exec('PRAGMA query_only = ON');
    }
    $intent = '`' . $prefix . 'gateway_easy_pay_gateway_intent`';
    $transaction = '`' . $prefix . 'transaction`';
    $cases = [
        'stale_initiated' => [
            "SELECT i.id FROM {$intent} i WHERE i.status = 'initiated' AND i.create_time < :cutoff",
            [':cutoff' => time() - 86400],
        ],
        'paid_without_matching_transaction' => [
            "SELECT i.id FROM {$intent} i WHERE i.status = 'paid' AND (i.platform_trade_no IS NULL OR i.platform_trade_no = '' OR NOT EXISTS (SELECT 1 FROM {$transaction} t WHERE t.transaction_number = i.platform_trade_no AND t.gateway = 'EasyPayGateway' AND t.order_id = i.order_id))",
            [],
        ],
    ];
    $result = ['scope' => 'historical_readonly', 'cutoff_seconds' => 86400, 'cases' => []];
    foreach ($cases as $name => [$sql, $params]) {
        $count = $db->prepare("SELECT COUNT(*) FROM ({$sql}) candidates");
        $count->execute($params);
        $rows = $db->prepare($sql . ' ORDER BY i.id ASC LIMIT 100');
        $rows->execute($params);
        $result['cases'][$name] = ['count' => (int) $count->fetchColumn(),
            'intent_ids' => array_map('intval', $rows->fetchAll(PDO::FETCH_COLUMN))];
    }
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "Read-only check failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
