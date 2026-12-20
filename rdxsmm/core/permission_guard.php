<?php
/**
 * Central, server-side administrator authorization.
 *
 * The legacy project originally used permission flags only to hide sidebar
 * links.  This guard runs for every admin connection, verifies that the
 * account is still active and blocks direct access to pages/actions that are
 * outside the administrator's assigned role.
 */
if (!defined('BDG_ADMIN_PERMISSION_GUARD_LOADED')) {
    define('BDG_ADMIN_PERMISSION_GUARD_LOADED', true);

    function admin_permission_keys(): array
    {
        return [
            'dashboard', 'users', 'wingomanager', 'trxwingomanager',
            'k3manager', '5dmanager', 'motoracingmanager', 'finance',
            'support', 'managegame',
        ];
    }

    function admin_permissions_empty(): array
    {
        return array_fill_keys(admin_permission_keys(), 0);
    }

    function admin_permissions_load(mysqli $db, int $adminId): array
    {
        $permissions = admin_permissions_empty();
        $permissions['__active'] = 0;
        $permissions['__primary'] = $adminId === 1 ? 1 : 0;
        if ($adminId < 1) {
            return $permissions;
        }

        try {
            $legacyResult = $db->query('SELECT * FROM nirvahaka_shonu WHERE unohs=' . $adminId . ' LIMIT 1');
            $legacy = $legacyResult ? $legacyResult->fetch_assoc() : null;
            if (!is_array($legacy) || (int)($legacy['sthiti'] ?? 0) !== 1) {
                return $permissions;
            }
            $permissions['__active'] = 1;

            if ($adminId === 1) {
                foreach (admin_permission_keys() as $key) {
                    $permissions[$key] = 1;
                }
            } else {
                foreach (['dashboard', 'wingomanager', 'k3manager', '5dmanager', 'finance', 'managegame'] as $key) {
                    if (array_key_exists($key, $legacy)) {
                        $permissions[$key] = (int)$legacy[$key] === 1 ? 1 : 0;
                    }
                }
                // Backwards-compatible mappings for installations whose legacy
                // admin table does not contain the newer granular role fields.
                $permissions['users'] = (int)($legacy['users'] ?? $permissions['managegame']) === 1 ? 1 : 0;
                $permissions['trxwingomanager'] = (int)($legacy['trxwingomanager'] ?? $permissions['wingomanager']) === 1 ? 1 : 0;
                $permissions['motoracingmanager'] = (int)($legacy['motoracingmanager'] ?? $permissions['managegame']) === 1 ? 1 : 0;
                $permissions['support'] = (int)($legacy['support'] ?? $permissions['managegame']) === 1 ? 1 : 0;
            }

            try {
                $roleResult = $db->query('SELECT * FROM app_admin_permissions WHERE admin_id=' . $adminId . ' LIMIT 1');
                $role = $roleResult ? $roleResult->fetch_assoc() : null;
                if (is_array($role) && $adminId !== 1) {
                    foreach (admin_permission_keys() as $key) {
                        if (array_key_exists($key, $role)) {
                            $permissions[$key] = (int)$role[$key] === 1 ? 1 : 0;
                        }
                    }
                }
            } catch (Throwable $roleError) {
                // The additive role table is installed by app_install_schema().
                // Until the first upgrade request completes, legacy flags remain
                // a safe and fully compatible fallback.
                error_log('[admin roles] ' . $roleError->getMessage());
            }
        } catch (Throwable $error) {
            error_log('[admin permission load] ' . $error->getMessage());
        }

        $GLOBALS['admin_permissions'] = $permissions;
        return $permissions;
    }

    function admin_permission_can(string $permission): bool
    {
        return (int)($GLOBALS['admin_permissions'][$permission] ?? 0) === 1;
    }

    function admin_permission_can_any(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (admin_permission_can((string)$permission)) {
                return true;
            }
        }
        return false;
    }

    function admin_permission_landing(): string
    {
        $routes = [
            'dashboard' => 'dashboard.php',
            'users' => 'users_center.php',
            'finance' => 'finance_center.php',
            'support' => 'live_chat.php',
            'wingomanager' => 'game_control_center.php#WinGo_30S',
            'trxwingomanager' => 'game_control_center.php#TrxWinGo_1M',
            'k3manager' => 'game_control_center.php#K3_1M',
            '5dmanager' => 'game_control_center.php#D5_1M',
            'motoracingmanager' => 'game_control_center.php#MotoRace_1M',
            'managegame' => 'feature_hub.php',
        ];
        foreach ($routes as $permission => $route) {
            if (admin_permission_can($permission)) {
                return $route;
            }
        }
        return 'index.php?nopermission=1';
    }

    function admin_permission_required_for_script(string $script): array
    {
        $script = strtolower(basename($script));
        if ($script === '' || in_array($script, [
            'index.php', 'maulyikarisalu.php', 'logout.php', 'compass.php',
            'conn.php', 'conn_drei.php', 'conn_funf.php', 'conn_zehn.php',
            'servertime.php',
        ], true)) {
            return [];
        }

        if ($script === 'game_control_center.php') {
            return ['wingomanager', 'trxwingomanager', 'k3manager', '5dmanager', 'motoracingmanager'];
        }
        if (preg_match('/^5d(?:1|3|5|10)min\.php$/', $script) || str_contains($script, '_aidudi')) {
            return ['5dmanager'];
        }
        if (preg_match('/^k3(?:1|3|5|10)min\.php$/', $script) || str_contains($script, '_kemuru')) {
            return ['k3manager'];
        }
        if (preg_match('/^wingo(?:1|3|5|10)min\.php$/', $script)
            || preg_match('/^(detavannunirvahisi|itticina_geluvu|maruhondisi_gellalu|mottavannupadeyiri|ottu_gellaluhogiondu)(?:_|\.)/', $script)) {
            return ['wingomanager'];
        }

        $finance = [
            'finance_center.php', 'deposits.php', 'manual_deposits.php',
            'deposit_update.php', 'deposit_update_approve.php', 'admin_deposit_req.php',
            'withdrawals.php', 'manage_withdraw.php', 'manage_withdrawaction.php',
            'withdrawal-accept-reject.php', 'withdraw_accept_list.php', 'withdraw_reject_list.php',
            'getwithdrawals.php', 'payment_methods.php', 'addupi.php', 'addupiimg.php',
            'addusdt.php', 'addimgusdt_2.php', 'usdtkids.php', 'update_recharge.php',
            'update_with_pay.php', 'ssp_without_quote_table_deposit.php',
        ];
        if (in_array($script, $finance, true)) {
            return ['finance'];
        }

        $support = [
            'live_chat.php', 'live_chat_feed.php', 'manage_support.php', 'deposite.php',
            'withprob.php', 'gamep.php', 'update_remarks.php', 'bank_accounts.php',
            'bankm.php', 'ifscm.php', 'site_messages.php', 'notifications.php',
        ];
        if (in_array($script, $support, true)) {
            return ['support'];
        }

        $users = [
            'users_center.php', 'manage_user.php', 'manage_useraction.php',
            'manage_user_data.php', 'manage_user_data_copy.php', 'user-details.php',
            'user_intelligence.php', 'bannedusers.php', 'autobanuser.php', 'banbybet.php',
            'agents_center.php', 'agentuser.php', 'manage_agent_users.php',
            'manage_reff_data.php', 'referrals.php', 'demouser.php', 'vip_manager.php',
            'activity_center.php', 'update_userpass.php', 'update_reffcode.php',
            'updatewalletnow.php', 'ssp_without_quote_table.php',
        ];
        if (in_array($script, $users, true)) {
            return ['users'];
        }

        if (in_array($script, ['dashboard.php', 'reports.php'], true)) {
            return ['dashboard'];
        }

        // Remaining authenticated pages are system, rewards, settings or
        // administrator operations and require the system role.
        return ['managegame'];
    }

    function admin_permission_deny(): void
    {
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private');
        exit('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Access denied</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#050813;color:#e2e8f0;font:14px system-ui}.box{max-width:520px;padding:32px;border:1px solid #293246;border-radius:20px;background:rgba(15,23,42,.88);box-shadow:0 24px 70px #0008}.box b{display:block;margin-bottom:10px;color:#fb7185;font-size:21px}.box a{display:inline-block;margin-top:18px;color:#67e8f9}</style><div class="box"><b>Administrator access denied</b>This account does not have permission to open this module or perform this action.<br><a href="' . htmlspecialchars(admin_permission_landing(), ENT_QUOTES, 'UTF-8') . '">Return to an allowed module</a></div></html>');
    }

    if (!empty($_SESSION['unohs']) && isset($conn) && $conn instanceof mysqli) {
        $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
        $permissions = admin_permissions_load($conn, (int)$_SESSION['unohs']);
        if ((int)($permissions['__active'] ?? 0) !== 1) {
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            http_response_code(401);
            if (!in_array(strtolower($script), ['logout.php', 'maulyikarisalu.php'], true)) {
                header('Location: index.php?disabled=1');
            }
            exit;
        }
        $required = admin_permission_required_for_script($script);
        if ($required && !admin_permission_can_any($required)) {
            admin_permission_deny();
        }
    }
}
