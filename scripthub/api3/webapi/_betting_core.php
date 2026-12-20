<?php
/**
 * Shared, transactional betting engine for the bundled WinGo, 5D, K3 and
 * TRX endpoints. Dynamic table names are resolved only from this whitelist.
 */
require_once __DIR__ . '/_app_api.php';

function app_bet_config(int $typeId): ?array
{
    static $games = [
        1  => ['family'=>'wingo','bet'=>'bajikattuttate','result'=>'gelluonduhogu','game'=>'WinGo_1M','feature'=>'game_WinGo_1M_enabled','interval'=>60],
        2  => ['family'=>'wingo','bet'=>'bajikattuttate_drei','result'=>'gelluonduhogu_drei','game'=>'WinGo_3M','feature'=>'game_WinGo_3M_enabled','interval'=>180],
        3  => ['family'=>'wingo','bet'=>'bajikattuttate_funf','result'=>'gelluonduhogu_funf','game'=>'WinGo_5M','feature'=>'game_WinGo_5M_enabled','interval'=>300],
        4  => ['family'=>'wingo','bet'=>'bajikattuttate_zehn','result'=>'gelluonduhogu_zehn','game'=>'WinGo_30S','feature'=>'game_WinGo_30S_enabled','interval'=>30],
        30 => ['family'=>'wingo','bet'=>'bajikattuttate_zehn','result'=>'gelluonduhogu_zehn','game'=>'WinGo_30S','feature'=>'game_WinGo_30S_enabled','interval'=>30],
        5  => ['family'=>'d5','bet'=>'bajikattuttate_aidudi','result'=>'gelluonduhogu_aidudi','game'=>'D5_1M','feature'=>'game_D5_1M_enabled','interval'=>60],
        6  => ['family'=>'d5','bet'=>'bajikattuttate_aidudi_drei','result'=>'gelluonduhogu_aidudi_drei','game'=>'D5_3M','feature'=>'game_D5_3M_enabled','interval'=>180],
        7  => ['family'=>'d5','bet'=>'bajikattuttate_aidudi_funf','result'=>'gelluonduhogu_aidudi_funf','game'=>'D5_5M','feature'=>'game_D5_5M_enabled','interval'=>300],
        8  => ['family'=>'d5','bet'=>'bajikattuttate_aidudi_zehn','result'=>'gelluonduhogu_aidudi_zehn','game'=>'D5_10M','feature'=>'game_D5_10M_enabled','interval'=>600],
        9  => ['family'=>'k3','bet'=>'bajikattuttate_kemuru','result'=>'gelluonduhogu_kemuru','game'=>'K3_1M','feature'=>'game_K3_1M_enabled','interval'=>60],
        10 => ['family'=>'k3','bet'=>'bajikattuttate_kemuru_drei','result'=>'gelluonduhogu_kemuru_drei','game'=>'K3_3M','feature'=>'game_K3_3M_enabled','interval'=>180],
        11 => ['family'=>'k3','bet'=>'bajikattuttate_kemuru_funf','result'=>'gelluonduhogu_kemuru_funf','game'=>'K3_5M','feature'=>'game_K3_5M_enabled','interval'=>300],
        12 => ['family'=>'k3','bet'=>'bajikattuttate_kemuru_zehn','result'=>'gelluonduhogu_kemuru_zehn','game'=>'K3_10M','feature'=>'game_K3_10M_enabled','interval'=>600],
        13 => ['family'=>'trx','bet'=>'bajikattuttate_trx','result'=>'gelluonduhogu_trx','game'=>'TrxWinGo_1M','feature'=>'game_TrxWinGo_1M_enabled','interval'=>60],
        14 => ['family'=>'trx','bet'=>'bajikattuttate_trx3','result'=>'gelluonduhogu_trx3','game'=>'TrxWinGo_3M','feature'=>'game_TrxWinGo_3M_enabled','interval'=>180],
        15 => ['family'=>'trx','bet'=>'bajikattuttate_trx5','result'=>'gelluonduhogu_trx5','game'=>'TrxWinGo_5M','feature'=>'game_TrxWinGo_5M_enabled','interval'=>300],
        16 => ['family'=>'trx','bet'=>'bajikattuttate_trx10','result'=>'gelluonduhogu_trx10','game'=>'TrxWinGo_10M','feature'=>'game_TrxWinGo_10M_enabled','interval'=>600],
    ];
    return $games[$typeId] ?? null;
}

function app_bet_valid_decimal($value): bool
{
    return is_scalar($value)
        && preg_match('/^(?:0|[1-9]\d{0,7})(?:\.\d{1,2})?$/', trim((string)$value)) === 1;
}

function app_bet_valid_positive_integer($value, int $maximum = 100000): bool
{
    $text = is_scalar($value) ? trim((string)$value) : '';
    return preg_match('/^[1-9]\d{0,8}$/', $text) === 1 && (int)$text <= $maximum;
}

function app_bet_valid_text($value, int $maximum = 1500): bool
{
    if (!is_scalar($value)) {
        return false;
    }
    $text = trim((string)$value);
    return $text !== ''
        && strlen($text) <= $maximum
        && preg_match('/^[A-Za-z0-9_,:|.\-]+$/', $text) === 1;
}

function app_bet_choose(int $n, int $r): int
{
    if ($n < $r || $r < 1) {
        return 1;
    }
    if ($r === 2) {
        return (int)(($n * ($n - 1)) / 2);
    }
    if ($r === 3) {
        return (int)(($n * ($n - 1) * ($n - 2)) / 6);
    }
    return 1;
}

function app_bet_k3_single_digit_count(array $parts): int
{
    $count = 0;
    foreach ($parts as $part) {
        if (preg_match('/^:[0-9]:$/', (string)$part) === 1) {
            $count++;
        }
    }
    return $count;
}

/** Preserve the multipliers used by the original K3 client, with malformed selections rejected. */
function app_bet_k3_multiplier(string $gameType, string $selectType): int
{
    $gameParts = explode(',', $gameType);
    if (count($gameParts) === 1) {
        $selection = explode(',', $selectType);
        $count = count($selection);
        if (in_array($gameType, ['1','2','3','6','7','8','10'], true)) {
            return $count;
        }
        if ($gameType === '4') {
            return app_bet_choose($count, 2);
        }
        if ($gameType === '5') {
            $base = max(0, $count - 1);
            $singles = app_bet_k3_single_digit_count($selection);
            return $singles > 1 ? max(0, ($count - $singles) * $singles) : $base;
        }
        if ($gameType === '9') {
            return app_bet_choose($count, 3);
        }
        return $count;
    }

    if ($gameType === '5,6') {
        $parts = explode(':,|', $selectType, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return 0;
        }
        $partForSix = explode(',', $parts[1]);
        $partForFive = explode(',', $parts[0]);
        $first = count($partForSix);
        $second = max(0, count($partForFive) - 1);
        $singles = app_bet_k3_single_digit_count($partForFive) + 1;
        if ($singles > 1) {
            $second = max(0, (count($partForFive) - $singles) * $singles);
        }
        return $first + $second;
    }

    if (in_array($gameType, ['4,9','4,10'], true)) {
        $parts = explode('.,|', $selectType, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return 0;
        }
        return app_bet_choose(count(explode(',', $parts[0])), 2)
            + app_bet_choose(count(explode(',', $parts[1])), 3);
    }

    if ($gameType === '9,10') {
        $count = max(0, count(explode(',', $selectType)) - 1);
        return app_bet_choose($count, 3) + 1;
    }

    if ($gameType === '4,9,10') {
        $parts = explode('.,|', $selectType, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return 0;
        }
        $first = app_bet_choose(count(explode(',', $parts[0])), 2);
        $secondCount = max(0, count(explode(',', $parts[1])) - 1);
        return $first + app_bet_choose($secondCount, 3) + 1;
    }

    return count(explode(',', $selectType));
}

function app_bet_multiplier(string $family, string $gameType, string $selectType): int
{
    if ($family === 'd5') {
        $parts = explode('|', $selectType);
        if (count($parts) > 100) {
            return 0;
        }
        foreach ($parts as $part) {
            if ($part === '') {
                return 0;
            }
        }
        return count($parts);
    }
    if ($family === 'k3') {
        return app_bet_k3_multiplier($gameType, $selectType);
    }
    return 1;
}

function app_bet_level(float $experience): int
{
    if ($experience >= 20000000) return 5;
    if ($experience >= 4000000) return 4;
    if ($experience >= 400000) return 3;
    if ($experience >= 30000) return 2;
    if ($experience >= 3000) return 1;
    return 0;
}

function app_bet_apply_vip(mysqli $db, int $userId, float $totalAmount, string $now): void
{
    $stmt = $db->prepare('SELECT expe,lvl FROM vip WHERE userid=? LIMIT 1 FOR UPDATE');
    if (!$stmt) throw new RuntimeException('VIP lock unavailable');
    $stmt->bind_param('i', $userId);
    if (!$stmt->execute()) throw new RuntimeException('VIP lock failed');
    $oldExperience = 0.0;
    $oldLevel = 0;
    $stmt->bind_result($oldExperience, $oldLevel);
    $found = $stmt->fetch();
    $stmt->close();

    $oldExperience = $found ? (float)$oldExperience : 0.0;
    $oldLevel = $found ? max(0, min(5, (int)$oldLevel)) : 0;
    $newExperience = $oldExperience + $totalAmount;
    $newLevel = app_bet_level($newExperience);

    if ($found) {
        $update = $db->prepare('UPDATE vip SET expe=?,lvl=?,createdate=? WHERE userid=?');
        if (!$update) throw new RuntimeException('VIP update unavailable');
        $update->bind_param('disi', $newExperience, $newLevel, $now, $userId);
    } else {
        $update = $db->prepare('INSERT INTO vip(userid,expe,lvl,createdate) VALUES (?,?,?,?)');
        if (!$update) throw new RuntimeException('VIP insert unavailable');
        $update->bind_param('idis', $userId, $newExperience, $newLevel, $now);
    }
    if (!$update->execute()) throw new RuntimeException('VIP update failed');
    $update->close();

    // VIP cash rewards are claimed from AddReceiveAward. Keeping experience
    // updates separate prevents the old automatic-credit + manual-claim double pay.
}

function app_bet_apply_commission(mysqli $db, int $userId, float $totalAmount, string $now): void
{
    $stmt = $db->prepare('SELECT code,code1,code2,code3,code4,code5 FROM shonu_subjects WHERE id=? LIMIT 1');
    if (!$stmt) throw new RuntimeException('Commission lookup unavailable');
    $stmt->bind_param('i', $userId);
    if (!$stmt->execute()) throw new RuntimeException('Commission lookup failed');
    $code0 = $code1 = $code2 = $code3 = $code4 = $code5 = null;
    $stmt->bind_result($code0, $code1, $code2, $code3, $code4, $code5);
    $found = $stmt->fetch();
    $stmt->close();
    if (!$found) return;

    $codes = [$code0, $code1, $code2, $code3, $code4, $code5];
    $rates = [0.85, 0.75, 0.50, 0.35, 0.20, 0.15];
    foreach ($codes as $index => $code) {
        $code = trim((string)$code);
        if ($code === '') continue;

        $owner = $db->prepare('SELECT id FROM shonu_subjects WHERE owncode=? AND status=1 LIMIT 1');
        if (!$owner) throw new RuntimeException('Commission owner lookup unavailable');
        $owner->bind_param('s', $code);
        if (!$owner->execute()) throw new RuntimeException('Commission owner lookup failed');
        $sponsorId = 0;
        $owner->bind_result($sponsorId);
        $ownerFound = $owner->fetch();
        $owner->close();
        $sponsorId = (int)$sponsorId;
        if (!$ownerFound || $sponsorId < 1 || $sponsorId === $userId) continue;

        $commission = round($totalAmount * $rates[$index] / 100, 2);
        if ($commission <= 0) continue;

        $wallet = $db->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? LIMIT 1 FOR UPDATE');
        if (!$wallet) throw new RuntimeException('Commission wallet lock unavailable');
        $wallet->bind_param('i', $sponsorId);
        if (!$wallet->execute()) throw new RuntimeException('Commission wallet lock failed');
        $before = 0.0;
        $wallet->bind_result($before);
        $walletFound = $wallet->fetch();
        $wallet->close();
        if (!$walletFound) continue;

        $before = round((float)$before, 2);
        $after = round($before + $commission, 2);
        $credit = $db->prepare('UPDATE shonu_kaichila SET motta=motta+? WHERE balakedara=?');
        if (!$credit) throw new RuntimeException('Commission credit unavailable');
        $credit->bind_param('di', $commission, $sponsorId);
        if (!$credit->execute() || $credit->affected_rows !== 1) throw new RuntimeException('Commission credit failed');
        $credit->close();

        $kind = 'LVLCOMM' . ($index + 1);
        $ledger = $db->prepare('INSERT INTO vyavahara(balakedara,ketebida,prakara,purba,bartaman,ayoga,koduvavanu,tiarikala) VALUES (?,?,?,?,?,?,?,?)');
        if (!$ledger) throw new RuntimeException('Commission ledger unavailable');
        $ledger->bind_param('idsdddis', $sponsorId, $totalAmount, $kind, $before, $after, $commission, $userId, $now);
        if (!$ledger->execute()) throw new RuntimeException('Commission ledger failed');
        $ledger->close();
    }
}

function app_bet_process(string $expectedFamily): void
{
    global $conn;
    app_api_require_post();
    $body = app_api_input();
    $required = ['amount','betCount','gameType','issuenumber','language','random','selectType','signature','timestamp','typeId'];
    foreach ($required as $field) {
        if (!array_key_exists($field, $body) || $body[$field] === null) {
            app_api_send(null, 7, 'Param is Invalid', 200, 6);
        }
    }

    app_api_require_signature($body);
    $user = app_api_user();

    if (!app_bet_valid_decimal($body['amount']) || (float)$body['amount'] < 1) {
        app_api_send(null, 7, "Invalid value for parameter 'Amount'", 200, 7);
    }
    if (!app_bet_valid_positive_integer($body['betCount'])) {
        app_api_send(null, 7, "Invalid value for parameter 'BetCount'", 200, 7);
    }
    $typeText = is_scalar($body['typeId']) ? trim((string)$body['typeId']) : '';
    if (preg_match('/^\d{1,3}$/', $typeText) !== 1) {
        app_api_send(null, 7, 'Unsupported game type', 200, 6);
    }
    $typeId = (int)$typeText;
    $config = app_bet_config($typeId);
    if (!$config || $config['family'] !== $expectedFamily) {
        app_api_send(null, 7, 'Unsupported game type', 200, 6);
    }

    $issue = is_scalar($body['issuenumber']) ? trim((string)$body['issuenumber']) : '';
    $gameType = is_scalar($body['gameType']) ? trim((string)$body['gameType']) : '';
    $selectType = is_scalar($body['selectType']) ? trim((string)$body['selectType']) : '';
    $random = is_scalar($body['random']) ? trim((string)$body['random']) : '';
    if (preg_match('/^[A-Za-z0-9_-]{1,80}$/', $issue) !== 1
        || !app_bet_valid_text($gameType, 120)
        || !app_bet_valid_text($selectType)
        || $random === '' || strlen($random) > 160) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }

    if (!app_setting_bool('betting_enabled', true)
        || !app_setting_bool((string)$config['feature'], true)) {
        app_api_send(null, 12, 'Betting is temporarily disabled', 200, 12);
    }
    $control = app_game_control((string)$config['game']);
    if ((int)($control['enabled'] ?? 1) !== 1) {
        app_api_send(null, 12, 'This game is temporarily disabled', 200, 12);
    }
    $interval = (int)$config['interval'];
    $secondsLeft = $interval - (time() % $interval);
    $lockSeconds = max(0, min(20, (int)($control['lock_before_close_seconds'] ?? 0)));
    if ($lockSeconds > 0 && $secondsLeft <= $lockSeconds) {
        app_api_send(null, 1, 'Betting is closed for the current period', 200, 404);
    }

    $amount = round((float)$body['amount'], 2);
    $betCount = (int)$body['betCount'];
    $multiplier = app_bet_multiplier($expectedFamily, $gameType, $selectType);
    $totalAmount = round($amount * $betCount * $multiplier, 2);
    if ($multiplier < 1 || $multiplier > 1000 || $totalAmount < 1 || $totalAmount > 100000000) {
        app_api_send(null, 7, 'Invalid bet selection', 200, 6);
    }

    $userId = (int)$user['id'];
    $now = date('Y-m-d H:i:s');
    $requestKey = hash('sha256', implode('|', [
        $userId, $typeId, $issue, $gameType, $selectType,
        number_format($amount, 2, '.', ''), $betCount, $random,
    ]));
    $hasIdempotency = app_table_exists('app_bet_requests');

    try {
        if (!$conn->begin_transaction()) {
            throw new RuntimeException('Could not start bet transaction');
        }

        if ($hasIdempotency) {
            $request = $conn->prepare("INSERT IGNORE INTO app_bet_requests(request_key,user_id,game_type_id,issue_number,bet_table,status,created_at) VALUES (?,?,?,?,?,'processing',?)");
            if (!$request) throw new RuntimeException('Bet request guard unavailable');
            $betTable = (string)$config['bet'];
            $request->bind_param('siisss', $requestKey, $userId, $typeId, $issue, $betTable, $now);
            if (!$request->execute()) throw new RuntimeException('Bet request guard failed');
            $isNewRequest = $request->affected_rows === 1;
            $request->close();
            if (!$isNewRequest) {
                $conn->commit();
                app_api_send(null, 0, 'Succeed', 200, 0);
            }
        }

        $resultTable = (string)$config['result'];
        $periodResult = $conn->query("SELECT atadaaidi FROM `{$resultTable}` ORDER BY kramasankhye DESC LIMIT 1 FOR UPDATE");
        $periodRow = $periodResult ? $periodResult->fetch_assoc() : null;
        if (!$periodRow || !hash_equals((string)$periodRow['atadaaidi'], $issue)) {
            $conn->rollback();
            app_api_send(null, 1, 'The current period is settled', 200, 404);
        }

        $wallet = $conn->prepare('SELECT motta FROM shonu_kaichila WHERE balakedara=? LIMIT 1 FOR UPDATE');
        if (!$wallet) throw new RuntimeException('Wallet lock unavailable');
        $wallet->bind_param('i', $userId);
        if (!$wallet->execute()) throw new RuntimeException('Wallet lock failed');
        $balance = 0.0;
        $wallet->bind_result($balance);
        $walletFound = $wallet->fetch();
        $wallet->close();
        if (!$walletFound || (float)$balance + 0.00001 < $totalAmount) {
            $conn->rollback();
            app_api_send(null, 1, 'Balance is not enough', 200, 142);
        }

        $betTable = (string)$config['bet'];
        $netAmount = round($totalAmount * 0.98, 2);
        $insert = $conn->prepare("INSERT INTO `{$betTable}`(byabaharkarta,kalaparichaya,prakar,ojana,menge,wettanzahl,ketebida,phalaphala,sesabida,tiarikala) VALUES (?,?,?,?,?,?,?,'perte',?,?)");
        if (!$insert) throw new RuntimeException('Bet insert unavailable');
        $insert->bind_param('isssdidds', $userId, $issue, $gameType, $selectType, $amount, $betCount, $totalAmount, $netAmount, $now);
        if (!$insert->execute() || $insert->affected_rows !== 1) throw new RuntimeException('Bet insert failed');
        $betId = (int)$conn->insert_id;
        $insert->close();

        $debit = $conn->prepare('UPDATE shonu_kaichila SET motta=motta-?,rebet=COALESCE(rebet,0)+? WHERE balakedara=? AND motta>=?');
        if (!$debit) throw new RuntimeException('Wallet debit unavailable');
        $debit->bind_param('ddid', $totalAmount, $totalAmount, $userId, $totalAmount);
        if (!$debit->execute() || $debit->affected_rows !== 1) throw new RuntimeException('Wallet debit failed');
        $debit->close();

        app_bet_apply_commission($conn, $userId, $totalAmount, $now);
        app_bet_apply_vip($conn, $userId, $totalAmount, $now);

        if ($hasIdempotency) {
            $complete = $conn->prepare("UPDATE app_bet_requests SET status='completed',bet_row_id=?,completed_at=? WHERE request_key=?");
            if (!$complete) throw new RuntimeException('Bet request completion unavailable');
            $complete->bind_param('iss', $betId, $now, $requestKey);
            if (!$complete->execute() || $complete->affected_rows !== 1) throw new RuntimeException('Bet request completion failed');
            $complete->close();
        }

        if (!$conn->commit()) throw new RuntimeException('Bet commit failed');
        app_api_send(null, 0, 'Succeed', 200, 0);
    } catch (Throwable $e) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        error_log('[app_bet] ' . $e->getMessage());
        app_api_send(null, 8, 'Service temporarily unavailable', 503, 8);
    }
}
