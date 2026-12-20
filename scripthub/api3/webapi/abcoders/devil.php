<?php
function getDBConnection(): mysqli
{
    $config = require dirname(__DIR__, 4) . '/config/database.php';
    $db = new mysqli((string)$config['host'], (string)$config['user'], (string)$config['password'], (string)$config['database'], (int)$config['port']);
    if ($db->connect_error) {
        error_log('[provider_database] Connection failed: ' . $db->connect_error);
        throw new RuntimeException('Database connection unavailable');
    }
    $db->set_charset((string)$config['charset']);
    return $db;
}

function provider_send(array $payload, int $http = 200): void
{
    http_response_code($http);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function provider_error(int $code, string $message): array
{
    return ['errorCode'=>$code,'message'=>$message];
}

function provider_request(): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') provider_send(provider_error(4, 'Invalid request method'), 405);
    $raw = (string)file_get_contents('php://input');
    $body = json_decode($raw, true);
    if (!is_array($body)) provider_send(provider_error(3, 'Invalid JSON payload'), 400);

    $secret = (string)getenv('APP_PROVIDER_WEBHOOK_SECRET');
    if (strlen($secret) < 24) {
        error_log('[provider_security] APP_PROVIDER_WEBHOOK_SECRET is not configured');
        provider_send(provider_error(4, 'Provider integration is not configured'), 503);
    }
    $allowedIps = array_values(array_filter(array_map('trim', explode(',', (string)getenv('APP_PROVIDER_ALLOWED_IPS')))));
    $remoteIp = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($allowedIps && !in_array($remoteIp, $allowedIps, true)) provider_send(provider_error(4, 'Provider IP is not allowed'), 403);

    $signature = strtolower(trim((string)($_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '')));
    $authorization = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? ''));
    $bearer = preg_match('/^Bearer\s+(.+)$/i', $authorization, $m) ? trim($m[1]) : '';
    $validHmac = preg_match('/^[a-f0-9]{64}$/', $signature) === 1
        && hash_equals(hash_hmac('sha256', $raw, $secret), $signature);
    $validBearer = $bearer !== '' && hash_equals($secret, $bearer);
    if (!$validHmac && !$validBearer) provider_send(provider_error(4, 'Provider authentication failed'), 401);
    return [$body, $raw];
}

function provider_install_schema(mysqli $db): void
{
    $sql = "CREATE TABLE IF NOT EXISTS app_provider_transactions (tx_key CHAR(64) NOT NULL, provider_tx_id VARCHAR(120) NOT NULL, user_id BIGINT NOT NULL, operation VARCHAR(40) NOT NULL, amount DECIMAL(18,2) NOT NULL DEFAULT 0, status VARCHAR(20) NOT NULL DEFAULT 'processing', response_json LONGTEXT NULL, created_at DATETIME NOT NULL, completed_at DATETIME NULL, PRIMARY KEY(tx_key), KEY idx_provider_user(user_id,created_at), KEY idx_provider_reference(provider_tx_id,operation)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$db->query($sql)) throw new RuntimeException('Provider transaction schema unavailable');
}

function provider_user_id($token): int
{
    $text = is_scalar($token) ? trim((string)$token) : '';
    return preg_match('/^[1-9]\d{0,18}$/', $text) === 1 ? (int)$text : 0;
}

function provider_amount($value, bool $allowZero = false): ?float
{
    $text = is_scalar($value) ? trim((string)$value) : '';
    if (preg_match('/^(?:0|[1-9]\d{0,8})(?:\.\d{1,2})?$/', $text) !== 1) return null;
    $amount = round((float)$text, 2);
    if ((!$allowZero && $amount <= 0) || $amount > 100000000) return null;
    return $amount;
}

function provider_reference(array $body): string
{
    $value = $body['transactionId'] ?? ($body['reqId'] ?? '');
    $value = is_scalar($value) ? trim((string)$value) : '';
    return preg_match('/^[A-Za-z0-9._:-]{1,120}$/', $value) === 1 ? $value : '';
}

function provider_begin(mysqli $db, string $operation, string $reference, int $userId, float $amount): ?array
{
    $key = hash('sha256', $operation . '|' . $userId . '|' . $reference);
    if (!$db->begin_transaction()) throw new RuntimeException('Provider transaction unavailable');
    $stmt = $db->prepare("INSERT IGNORE INTO app_provider_transactions(tx_key,provider_tx_id,user_id,operation,amount,status,created_at) VALUES (?,?,?,?,?,'processing',NOW())");
    if (!$stmt) throw new RuntimeException('Provider transaction guard unavailable');
    $stmt->bind_param('ssisd', $key, $reference, $userId, $operation, $amount);
    if (!$stmt->execute()) throw new RuntimeException('Provider transaction guard failed');
    $created = $stmt->affected_rows === 1;
    $stmt->close();
    if ($created) return null;

    $stmt = $db->prepare('SELECT status,response_json FROM app_provider_transactions WHERE tx_key=? LIMIT 1');
    if (!$stmt) throw new RuntimeException('Provider replay lookup unavailable');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $status = $responseJson = null;
    $stmt->bind_result($status, $responseJson);
    $found = $stmt->fetch();
    $stmt->close();
    $db->rollback();
    if ($found && $status === 'completed' && is_string($responseJson)) {
        $response = json_decode($responseJson, true);
        return is_array($response) ? $response : provider_error(4, 'Stored provider response is invalid');
    }
    throw new RuntimeException('Provider transaction is already processing');
}

function provider_complete(mysqli $db, string $operation, string $reference, int $userId, array $response): void
{
    $key = hash('sha256', $operation . '|' . $userId . '|' . $reference);
    $json = json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $stmt = $db->prepare("UPDATE app_provider_transactions SET status='completed',response_json=?,completed_at=NOW() WHERE tx_key=? AND status='processing'");
    if (!$stmt) throw new RuntimeException('Provider completion unavailable');
    $stmt->bind_param('ss', $json, $key);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new RuntimeException('Provider completion failed');
    $stmt->close();
    if (!$db->commit()) throw new RuntimeException('Provider commit failed');
}

function provider_lock_wallet(mysqli $db, int $userId): float
{
    $stmt = $db->prepare('SELECT w.motta FROM shonu_kaichila w INNER JOIN shonu_subjects s ON s.id=w.balakedara WHERE w.balakedara=? AND s.status=1 LIMIT 1 FOR UPDATE');
    if (!$stmt) throw new RuntimeException('Provider wallet lock unavailable');
    $stmt->bind_param('i', $userId);
    if (!$stmt->execute()) throw new RuntimeException('Provider wallet lock failed');
    $balance = 0.0;
    $stmt->bind_result($balance);
    $found = $stmt->fetch();
    $stmt->close();
    if (!$found) throw new RuntimeException('Invalid or blocked user');
    return round((float)$balance, 2);
}

function provider_success(int $userId, float $balance, string $reference, string $currency = 'INR'): array
{
    return ['errorCode'=>0,'message'=>'Success','username'=>(string)$userId,'currency'=>$currency,'balance'=>round($balance,2),'txId'=>$reference,'token'=>(string)$userId];
}

