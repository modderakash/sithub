<?php
require_once __DIR__ . '/_app_api.php';

date_default_timezone_set((string)app_setting('timezone', 'Asia/Kolkata'));
app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$authUser = app_api_user();
$userId = (int)$authUser['id'];

try {
    $stmt = $conn->prepare('SELECT mobile,email,codechorkamukala,createdate,shonullgnt FROM shonu_subjects WHERE id=? LIMIT 1');
    if (!$stmt) {
        throw new RuntimeException('User profile query is unavailable.');
    }
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $mobile = '';
    $email = '';
    $nickname = '';
    $createdAt = '';
    $lastLogin = '';
    $stmt->bind_result($mobile, $email, $nickname, $createdAt, $lastLogin);
    $found = $stmt->fetch();
    $stmt->close();
    if (!$found) {
        app_api_send(null, 4, 'No operation permission', 401, 2);
    }

    $balance = 0.0;
    if (app_table_exists('shonu_kaichila')) {
        $wallet = $conn->prepare('SELECT COALESCE(motta,0) FROM shonu_kaichila WHERE balakedara=? LIMIT 1');
        if ($wallet) {
            $wallet->bind_param('i', $userId);
            $wallet->execute();
            $wallet->bind_result($walletBalance);
            if ($wallet->fetch()) {
                $balance = (float)$walletBalance;
            }
            $wallet->close();
        }
    }

    $uRate = 93.0;
    if (app_table_exists('tbl_pg') && app_column_exists('tbl_pg', 'value') && app_column_exists('tbl_pg', 'rate')) {
        $rateKey = 'usdt';
        $rate = $conn->prepare('SELECT rate FROM tbl_pg WHERE value=? LIMIT 1');
        if ($rate) {
            $rate->bind_param('s', $rateKey);
            $rate->execute();
            $rate->bind_result($storedRate);
            if ($rate->fetch() && is_numeric($storedRate)) {
                $uRate = (float)$storedRate;
            }
            $rate->close();
        }
    }

    $unread = 0;
    if (app_table_exists('notification') && app_column_exists('notification', 'user_id') && app_column_exists('notification', 'state')) {
        $notice = $conn->prepare('SELECT COUNT(*) FROM notification WHERE user_id=? AND state=0');
        if ($notice) {
            $notice->bind_param('i', $userId);
            $notice->execute();
            $notice->bind_result($legacyUnread);
            if ($notice->fetch()) {
                $unread += (int)$legacyUnread;
            }
            $notice->close();
        }
    }
    if (app_table_exists('app_notifications') && app_table_exists('app_notification_reads')) {
        $notice = $conn->prepare('SELECT COUNT(*) FROM app_notifications n WHERE n.enabled=1 AND (n.user_id IS NULL OR n.user_id=?) AND NOT EXISTS (SELECT 1 FROM app_notification_reads r WHERE r.notification_id=n.id AND r.user_id=? AND r.state=1)');
        if ($notice) {
            $notice->bind_param('ii', $userId, $userId);
            $notice->execute();
            $notice->bind_result($appUnread);
            if ($notice->fetch()) {
                $unread += (int)$appUnread;
            }
            $notice->close();
        }
    }

    $userPhoto = '1';
    if (app_table_exists('app_user_preferences') && app_column_exists('app_user_preferences', 'user_photo')) {
        $photoStmt = $conn->prepare('SELECT user_photo FROM app_user_preferences WHERE user_id=? LIMIT 1');
        if ($photoStmt) {
            $photoStmt->bind_param('i', $userId);
            $photoStmt->execute();
            $photoStmt->bind_result($savedPhoto);
            if ($photoStmt->fetch() && preg_match('/^(?:[1-9]|1[0-9]|20)$/', (string)$savedPhoto)) {
                $userPhoto = (string)$savedPhoto;
            }
            $photoStmt->close();
        }
    }

    $language = $body['language'];
    if (app_column_exists('shonu_subjects', 'useLanguage')) {
        $languageStmt = $conn->prepare('SELECT useLanguage FROM shonu_subjects WHERE id=? LIMIT 1');
        if ($languageStmt) {
            $languageStmt->bind_param('i', $userId);
            $languageStmt->execute();
            $languageStmt->bind_result($savedLanguage);
            if ($languageStmt->fetch() && $savedLanguage !== null && $savedLanguage !== '') {
                $language = $savedLanguage;
            }
            $languageStmt->close();
        }
    } elseif (app_table_exists('app_user_preferences')) {
        $languageStmt = $conn->prepare('SELECT language FROM app_user_preferences WHERE user_id=? LIMIT 1');
        if ($languageStmt) {
            $languageStmt->bind_param('i', $userId);
            $languageStmt->execute();
            $languageStmt->bind_result($savedLanguage);
            if ($languageStmt->fetch() && $savedLanguage !== null && $savedLanguage !== '') {
                $language = $savedLanguage;
            }
            $languageStmt->close();
        }
    }

    $displayMobile = app_payment_display_mobile((string)$mobile);

    $groupAuth = [];
    for ($i = 0; $i <= 9; $i++) {
        $groupAuth[] = (string)$i;
    }
    $groupData = [];
    foreach ([11, 12, 15, 16, 17, 18, 19, 20] as $id) {
        $groupData[] = ['id' => $id, 'isShow' => true];
    }

    app_api_send([
        'userId' => $userId,
        'userPhoto' => $userPhoto,
        'userName' => $displayMobile,
        'nickName' => (string)$nickname,
        'amount' => round($balance, 4),
        'uRate' => $uRate,
        'sign' => app_payment_user_signature($userId, (string)$mobile, (string)$nickname, (string)$createdAt),
        'amountofCode' => 0.0,
        'isWithdraw' => null,
        'message' => null,
        'withdrawCount' => 0,
        'addTime' => (string)$createdAt,
        'userLoginDate' => (string)$lastLogin,
        'startTime' => null,
        'endTime' => null,
        'fee' => 0.0,
        'unRead' => $unread,
        'facebookAppID' => null,
        'googleAppID' => null,
        'twitterAppID' => null,
        'keyCode' => null,
        'trxRate' => 10.0,
        'uGold' => 0.0,
        'googleVerify' => 0,
        'isvalidator' => 0,
        'isRePwd' => '1',
        'integral' => 0,
        'isOpenPointMall' => '0',
        'isOpenAmountOfCode' => '1',
        'isOpenOfficialRechargeInputDialog' => '0',
        'isAllowUserAddUSDT' => app_setting_bool('payment_usdt_demo_enabled', true) ? '1' : '0',
        'isShowWalletTotalCT' => '0',
        'isShowRechargeBankList' => '0',
        'isPopupCommissionSwitch' => '0',
        'groupDataShowAuth' => $groupData,
        'verifyMethods' => ['mobile' => $displayMobile, 'email' => (string)$email, 'google' => '0'],
        'regType' => 1,
        'userGroupAuth' => $groupAuth,
        'bindReward' => 0.0,
        'isGoogle' => '0',
        'isOpenChampion' => '0',
        'isAllowWithdraw' => app_setting_bool('withdraw_enabled', true) ? 1 : 0,
        'useLanguage' => $language,
    ]);
} catch (Throwable $error) {
    error_log('[GetUserInfo] ' . $error->getMessage());
    app_api_send(null, 8, 'User information is temporarily unavailable', 503, 8);
}
