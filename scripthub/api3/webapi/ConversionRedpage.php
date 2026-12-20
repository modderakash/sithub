<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['giftCode']);
$giftCode = is_scalar($body['giftCode']) ? strtoupper(trim((string)$body['giftCode'])) : '';
if (preg_match('/^[A-Z0-9_-]{4,64}$/', $giftCode) !== 1) {
    app_api_send(null, 1, 'Redemption code error', 200, 230);
}
$userId = (int)$user['id'];
try {
    $conn->begin_transaction();
    app_reward_lock_wallet($conn, $userId);
    $code = $conn->prepare("SELECT identite,utilisateurmax,prix,nombredutilisateurs FROM hodike_nirvahaka WHERE enserie=? AND shonu='1' LIMIT 1 FOR UPDATE");
    if (!$code) throw new RuntimeException('Gift code lookup unavailable');
    $code->bind_param('s', $giftCode);
    if (!$code->execute()) throw new RuntimeException('Gift code lookup failed');
    $codeId = $maximum = $used = 0;
    $price = 0.0;
    $code->bind_result($codeId, $maximum, $price, $used);
    $found = $code->fetch();
    $code->close();
    if (!$found || (int)$used >= (int)$maximum || (float)$price <= 0 || (float)$price > 10000000) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Redemption code error', 200, 230);
    }
    $claim = $conn->prepare('SELECT kani FROM hodike_balakedara WHERE serial=? AND userkani=? LIMIT 1');
    if (!$claim) throw new RuntimeException('Gift claim lookup unavailable');
    $claim->bind_param('si', $giftCode, $userId);
    if (!$claim->execute()) throw new RuntimeException('Gift claim lookup failed');
    $claimId = 0;
    $claim->bind_result($claimId);
    $alreadyClaimed = $claim->fetch();
    $claim->close();
    if ($alreadyClaimed) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Redemption code error', 200, 230);
    }
    $increment = $conn->prepare("UPDATE hodike_nirvahaka SET nombredutilisateurs=nombredutilisateurs+1 WHERE identite=? AND nombredutilisateurs<utilisateurmax AND shonu='1'");
    if (!$increment) throw new RuntimeException('Gift code update unavailable');
    $increment->bind_param('i', $codeId);
    if (!$increment->execute() || $increment->affected_rows !== 1) throw new RuntimeException('Gift code is exhausted');
    $increment->close();
    $now = date('Y-m-d H:i:s');
    $insert = $conn->prepare('INSERT INTO hodike_balakedara(userkani,serial,price,shonu) VALUES (?,?,?,?)');
    if (!$insert) throw new RuntimeException('Gift claim insert unavailable');
    $insert->bind_param('isds', $userId, $giftCode, $price, $now);
    if (!$insert->execute() || $insert->affected_rows !== 1) throw new RuntimeException('Gift claim insert failed');
    $insert->close();
    app_reward_credit_wallet($conn, $userId, (float)$price);
    $conn->commit();
    app_api_send(null, 0, 'Succeed', 200, 0);
} catch (Throwable $e) {
    app_reward_rollback($conn);
    error_log('[gift_code] ' . $e->getMessage());
    app_api_send(null, 8, 'Unable to redeem code', 503, 8);
}

