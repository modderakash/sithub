<?php
declare(strict_types=1);

require_once __DIR__ . '/core/legacy_action_guard.php';
header('Content-Type: text/plain; charset=utf-8');
require_once __DIR__ . '/conn.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['editid'], $_POST['amount'])) {
    echo '0';
    exit;
}

$userId = (int)$_POST['editid'];
$amount = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
if ($userId < 1 || $amount === false || $amount < 0) {
    echo '0';
    exit;
}

try {
    $stmt = $conn->prepare('UPDATE dailysalary SET salary=? WHERE userid=? AND status=0 ORDER BY createdate DESC LIMIT 1');
    if (!$stmt) throw new RuntimeException($conn->error);
    $value = (float)$amount;
    $stmt->bind_param('di', $value, $userId);
    $ok = $stmt->execute();
    $stmt->close();
    echo $ok ? '1' : '0';
} catch (Throwable $e) {
    error_log('[admin updatesalaryNow] ' . $e->getMessage());
    echo '0';
}
