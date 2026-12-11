<?php
/**
 * Official V10 10.7.5 HTTP payment contract on a disposable local fixture only.
 * The administrator first installs/enables EasyPayGateway and saves synthetic
 * merchant settings through the native plugin API. This test never opens the
 * configured submit URL or uses a real payment provider.
 *
 * Required environment: ROOT, EASY_TEST_ADMIN_PATH, EASY_TEST_ADMIN_JWT,
 * EASY_TEST_CLIENT_JWT, EASY_TEST_CLIENT_ID, EASY_TEST_MERCHANT_ID,
 * EASY_TEST_MERCHANT_KEY, EASY_TEST_DB_USER, EASY_TEST_DB_PASSWORD.
 */
declare(strict_types=1);

function requiredEnv(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        throw new RuntimeException('Missing controlled fixture setting: ' . $name);
    }
    return $value;
}

function check(bool $ok, string $case): void
{
    if (!$ok) {
        throw new RuntimeException('Failed: ' . $case);
    }
    echo 'PASS ' . $case . PHP_EOL;
}

function api(string $method, string $path, ?array $payload = null, string $token = ''): array
{
    $url = 'http://127.0.0.1:18995' . $path;
    $curl = curl_init($url);
    $headers = ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'];
    if ($token !== '') {
        $headers[] = 'Authorization: Bearer ' . $token;
    }
    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
    }
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_FOLLOWLOCATION => false,
    ];
    if ($payload !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_THROW_ON_ERROR);
    }
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $code = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if (!is_string($body)) {
        throw new RuntimeException('Local HTTP request failed');
    }
    return [$code, $body, json_decode($body, true)];
}

function nativeSuccess(array $response, string $case): array
{
    [$http, , $json] = $response;
    check($http === 200 && is_array($json) && (int) ($json['status'] ?? 0) === 200, $case);
    return $json;
}

function signed(array $fields, string $key): array
{
    $parts = [];
    foreach ($fields as $name => $value) {
        if ($name === 'sign' || $name === 'sign_type' || $value === '' || $value === null) {
            continue;
        }
        $parts[(string) $name] = (string) $value;
    }
    ksort($parts, SORT_STRING);
    $pairs = [];
    foreach ($parts as $name => $value) {
        $pairs[] = $name . '=' . $value;
    }
    $fields['sign'] = md5(implode('&', $pairs) . $key);
    return $fields;
}

function cents($amount): int
{
    if (!preg_match('/^([0-9]+)(?:\.([0-9]{1,2}))?$/D', (string) $amount, $parts)) {
        throw new RuntimeException('Native amount is not an exact decimal');
    }
    return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
}

function notify(array $fields): string
{
    [$http, $body] = api('GET', '/gateway/easy_pay_gateway/index/notifyHandle?' . http_build_query($fields));
    check($http === 200 && in_array($body, ['success', 'fail'], true), 'native callback returns the plain text contract');
    return $body;
}

function one(PDO $db, string $sql, array $args = []): ?array
{
    $query = $db->prepare($sql);
    $query->execute($args);
    $row = $query->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function rows(PDO $db, string $sql, array $args = []): array
{
    $query = $db->prepare($sql);
    $query->execute($args);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function createArtificial(string $adminPath, string $adminJwt, int $clientId, string $label): int
{
    $json = nativeSuccess(api('POST', '/' . $adminPath . '/v1/order', [
        'type' => 'artificial', 'client_id' => $clientId, 'amount' => '1.00',
        'description' => 'Synthetic EasyPay ' . $label,
    ], $adminJwt), 'native OrderModel creates synthetic ' . $label . ' order');
    $id = (int) ($json['data']['id'] ?? 0);
    check($id > 0 && cents($json['data']['amount'] ?? '') === 100, 'native order amount is exact');
    return $id;
}

function beginPayment(PDO $db, string $clientJwt, int $orderId): string
{
    $json = nativeSuccess(api('POST', '/console/v1/pay', [
        'id' => $orderId, 'gateway' => 'EasyPayGateway',
    ], $clientJwt), 'native OrderTmpModel creates a payment attempt');
    check(($json['code'] ?? '') === 'Unpaid' && is_string($json['data']['html'] ?? null),
        'native pay returns redirect form');
    $html = $json['data']['html'];
    check(strpos($html, 'https://pay.example.invalid/submit.php') !== false
        && strpos($html, 'data-v10-payment-mode="redirect"') !== false,
        'form points only at the synthetic submit URL');
    if (!preg_match('/name="out_trade_no" value="([A-Za-z0-9_-]{10,64})"/', $html, $match)) {
        throw new RuntimeException('Native form omitted the merchant order number');
    }
    $number = $match[1];
    $tmp = one($db, 'SELECT order_id,tmp_order_id2 FROM idcsmart_order_tmp WHERE tmp_order_id2=?', [$number]);
    $intent = one($db, 'SELECT order_id,expected_amount,status FROM idcsmart_gateway_easy_pay_gateway_intent WHERE out_trade_no=?', [$number]);
    check($tmp && (int) $tmp['order_id'] === $orderId && $intent
        && (int) $intent['order_id'] === $orderId && $intent['expected_amount'] === '1.00'
        && $intent['status'] === 'initiated', 'native temporary order and plugin intent have the same owner and amount');
    return $number;
}

function state(PDO $db, int $orderId, int $clientId): array
{
    $order = one($db, 'SELECT status,amount,amount_unpaid,credit FROM idcsmart_order WHERE id=?', [$orderId]);
    $client = one($db, 'SELECT credit FROM idcsmart_client WHERE id=?', [$clientId]);
    $transactions = rows($db, 'SELECT id,amount,gateway,transaction_number FROM idcsmart_transaction WHERE order_id=? ORDER BY id', [$orderId]);
    $credits = rows($db, 'SELECT id,amount,type FROM idcsmart_client_credit WHERE order_id=? ORDER BY id', [$orderId]);
    return [$order, $client, $transactions, $credits];
}

try {
    check(PHP_SAPI === 'cli' && extension_loaded('pdo_mysql') && extension_loaded('curl'),
        'CLI, PDO MySQL and cURL are available');
    $root = realpath(requiredEnv('ROOT'));
    check($root !== false && strpos($root, '/dev/shm/') === 0
        && is_file($root . '/vendor/autoload.php') && is_file($root . '/app/common/model/OrderTmpModel.php'),
        'official V10 runtime is the isolated /dev/shm fixture');
    $adminPath = requiredEnv('EASY_TEST_ADMIN_PATH');
    check((bool) preg_match('/^[A-Za-z0-9_-]+$/D', $adminPath), 'native administrator path is valid');
    $adminJwt = requiredEnv('EASY_TEST_ADMIN_JWT');
    $clientJwt = requiredEnv('EASY_TEST_CLIENT_JWT');
    $clientId = (int) requiredEnv('EASY_TEST_CLIENT_ID');
    $merchantId = requiredEnv('EASY_TEST_MERCHANT_ID');
    $merchantKey = requiredEnv('EASY_TEST_MERCHANT_KEY');
    check($clientId > 0 && preg_match('/^[1-9][0-9]{0,18}$/D', $merchantId) === 1
        && strlen($merchantKey) >= 8, 'synthetic client and merchant settings are valid');
    $db = new PDO('mysql:host=127.0.0.1;port=18996;dbname=v10_public_fixture;charset=utf8mb4',
        requiredEnv('EASY_TEST_DB_USER'), requiredEnv('EASY_TEST_DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false]);
    check((string) $db->query('SELECT DATABASE()')->fetchColumn() === 'v10_public_fixture'
        && (int) $db->query('SELECT @@port')->fetchColumn() === 18996,
        'connection is the dedicated native fixture database on port 18996');
    check((bool) one($db, 'SELECT id FROM idcsmart_client WHERE id=?', [$clientId]), 'synthetic fixture client exists');
    $plugin = one($db, "SELECT status,config FROM idcsmart_plugin WHERE module='gateway' AND name='EasyPayGateway'");
    $config = json_decode((string) ($plugin['config'] ?? ''), true);
    check($plugin && (int) $plugin['status'] === 1 && is_array($config)
        && (string) ($config['merchant_id'] ?? '') === $merchantId
        && (string) ($config['merchant_key'] ?? '') === $merchantKey
        && (string) ($config['submit_url'] ?? '') === 'https://pay.example.invalid/submit.php'
        && strpos((string) ($config['callback_base_url'] ?? ''), 'https://') === 0,
        'native backend saved only synthetic EasyPay settings');

    $otherOrder = createArtificial($adminPath, $adminJwt, $clientId, 'other-gateway');
    $targetOrder = createArtificial($adminPath, $adminJwt, $clientId, 'target');
    $sameTrade = 'SYN-CROSS-' . bin2hex(random_bytes(8));
    nativeSuccess(api('PUT', '/' . $adminPath . '/v1/order/' . $otherOrder . '/status/paid',
        ['transaction_number' => $sameTrade], $adminJwt), 'native OrderModel records the other gateway transaction');
    $other = one($db, 'SELECT gateway,transaction_number FROM idcsmart_transaction WHERE order_id=? AND transaction_number=?',
        [$otherOrder, $sameTrade]);
    check($other && $other['gateway'] !== 'EasyPayGateway', 'other gateway owns the original transaction number');

    $first = beginPayment($db, $clientJwt, $targetOrder);
    $second = beginPayment($db, $clientJwt, $targetOrder);
    check($first !== $second, 'two native payment attempts have distinct merchant order numbers');
    $before = state($db, $targetOrder, $clientId);
    $base = ['pid' => $merchantId, 'trade_no' => $sameTrade, 'out_trade_no' => $first,
        'type' => 'alipay', 'money' => '1.00', 'trade_status' => 'TRADE_SUCCESS', 'sign_type' => 'MD5'];
    $valid = signed($base, $merchantKey);
    $badSignature = $valid;
    $badSignature['sign'] = str_repeat('0', 32);
    check(notify($badSignature) === 'fail' && state($db, $targetOrder, $clientId) === $before,
        'forged signature cannot alter the native ledger');
    $badMerchant = signed(array_replace($base, ['pid' => '999999999']), $merchantKey);
    check(notify($badMerchant) === 'fail' && state($db, $targetOrder, $clientId) === $before,
        'wrong merchant cannot alter the native ledger');
    $badAmount = signed(array_replace($base, ['money' => '1.01']), $merchantKey);
    check(notify($badAmount) === 'fail' && state($db, $targetOrder, $clientId) === $before,
        'signed amount differing from the frozen intent is rejected');
    try {
        $db->prepare('UPDATE idcsmart_gateway_easy_pay_gateway_intent SET order_id=? WHERE out_trade_no=?')
            ->execute([$otherOrder, $first]);
        check(notify($valid) === 'fail' && state($db, $targetOrder, $clientId) === $before,
            'mismatched intent and native temporary order ownership is rejected');
    } finally {
        $db->prepare('UPDATE idcsmart_gateway_easy_pay_gateway_intent SET order_id=? WHERE out_trade_no=?')
            ->execute([$targetOrder, $first]);
    }

    check(notify($valid) === 'success', 'cross gateway identical transaction number reaches native payment');
    $paid = state($db, $targetOrder, $clientId);
    check($paid[0]['status'] === 'Paid' && $paid[0]['amount_unpaid'] === '0.00'
        && count($paid[2]) === 1 && $paid[2][0]['gateway'] === 'EasyPayGateway'
        && $paid[2][0]['transaction_number'] === $sameTrade,
        'native OrderTmpModel credits the correct order exactly once');
    check(notify($valid) === 'success' && state($db, $targetOrder, $clientId) === $paid,
        'first payment callback is idempotent');

    $secondTrade = 'SYN-OVER-' . bin2hex(random_bytes(8));
    $secondNotify = signed(array_replace($base,
        ['trade_no' => $secondTrade, 'out_trade_no' => $second]), $merchantKey);
    check(notify($secondNotify) === 'success', 'second genuine payment to an already Paid order reaches native handling');
    $overpaid = state($db, $targetOrder, $clientId);
    check($overpaid[0]['status'] === 'Paid' && count($overpaid[2]) === 2
        && $overpaid[2][1]['transaction_number'] === $secondTrade
        && count($overpaid[3]) === count($paid[3]) + 1
        && $overpaid[3][count($overpaid[3]) - 1]['type'] === 'Overpayment'
        && cents($overpaid[3][count($overpaid[3]) - 1]['amount']) === 100
        && cents($overpaid[1]['credit']) === cents($paid[1]['credit']) + 100,
        'native overpayment creates one transaction and one balance credit');
    check(one($db, 'SELECT id FROM idcsmart_order_tmp WHERE tmp_order_id2=?', [$second]) === null,
        'native core removed the second temporary order after overpayment');
    check(notify($secondNotify) === 'success' && state($db, $targetOrder, $clientId) === $overpaid,
        'repeat callback after native temporary order cleanup changes no amount');
    echo json_encode(['status' => 'OK', 'other_order_id' => $otherOrder,
        'paid_order_id' => $targetOrder, 'native_transactions' => 2,
        'native_overpayment_credits' => 1], JSON_THROW_ON_ERROR) . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'native_http: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
