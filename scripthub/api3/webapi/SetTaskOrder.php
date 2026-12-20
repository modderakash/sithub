<?php
require_once __DIR__ . '/_reward_core.php';
[$body, $user] = app_reward_request(['taskId']);
if (!app_setting_bool('referral_enabled', true) || !app_setting_bool('bonus_enabled', true)) {
    app_api_send(null, 12, 'Referral rewards are temporarily disabled', 200, 12);
}
$taskId = app_reward_task_id($body['taskId'], 1, 13);
if ($taskId === 0) app_api_send(null, 7, 'Invalid referral task', 200, 6);
$people = [1=>1,2=>3,3=>10,4=>30,5=>60,6=>100,7=>200,8=>500,9=>1000,10=>5000,11=>10000,12=>20000,13=>50000];
$rewards = [1=>55.0,2=>155.0,3=>555.0,4=>1555.0,5=>2955.0,6=>5655.0,7=>11555.0,8=>28555.0,9=>58555.0,10=>365555.0,11=>765555.0,12=>1655555.0,13=>3655555.0];
$userId = (int)$user['id'];
try {
    $conn->begin_transaction();
    app_reward_lock_wallet($conn, $userId);
    $claim = $conn->prepare('SELECT id FROM noitativni_sonub WHERE arthur=? AND fleck=? AND status=1 LIMIT 1');
    if (!$claim) throw new RuntimeException('Referral claim lookup unavailable');
    $claim->bind_param('ii', $userId, $taskId);
    if (!$claim->execute()) throw new RuntimeException('Referral claim lookup failed');
    $claimId = 0;
    $claim->bind_result($claimId);
    $alreadyClaimed = $claim->fetch();
    $claim->close();
    if ($alreadyClaimed) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Referral reward already received', 200, 501);
    }

    $subject = $conn->prepare('SELECT owncode FROM shonu_subjects WHERE id=? LIMIT 1');
    if (!$subject) throw new RuntimeException('Referral code lookup unavailable');
    $subject->bind_param('i', $userId);
    if (!$subject->execute()) throw new RuntimeException('Referral code lookup failed');
    $ownCode = '';
    $subject->bind_result($ownCode);
    $subject->fetch();
    $subject->close();
    if (trim((string)$ownCode) === '') {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Referral code is unavailable', 200, 502);
    }

    $qualified = $conn->prepare('SELECT COUNT(*) FROM (SELECT t.balakedara FROM thevani t INNER JOIN shonu_subjects s ON s.id=t.balakedara WHERE s.code=? AND t.sthiti=1 GROUP BY t.balakedara HAVING SUM(t.motta)>=300) qualified_users');
    if (!$qualified) throw new RuntimeException('Referral eligibility lookup unavailable');
    $qualified->bind_param('s', $ownCode);
    if (!$qualified->execute()) throw new RuntimeException('Referral eligibility lookup failed');
    $qualifiedPeople = 0;
    $qualified->bind_result($qualifiedPeople);
    $qualified->fetch();
    $qualified->close();
    if ((int)$qualifiedPeople < $people[$taskId]) {
        app_reward_rollback($conn);
        app_api_send(null, 1, 'Referral task requirement is not met', 200, 502);
    }

    $status = 1;
    $now = date('Y-m-d H:i:s');
    $insert = $conn->prepare('INSERT INTO noitativni_sonub(arthur,fleck,status,time) VALUES (?,?,?,?)');
    if (!$insert) throw new RuntimeException('Referral claim insert unavailable');
    $insert->bind_param('iiis', $userId, $taskId, $status, $now);
    if (!$insert->execute() || $insert->affected_rows !== 1) throw new RuntimeException('Referral claim insert failed');
    $insert->close();
    app_reward_credit_wallet($conn, $userId, $rewards[$taskId]);
    $conn->commit();
    app_api_send(null, 0, 'Succeed', 200, 0);
} catch (Throwable $e) {
    app_reward_rollback($conn);
    error_log('[referral_reward] ' . $e->getMessage());
    app_api_send(null, 8, 'Unable to apply referral reward', 503, 8);
}

