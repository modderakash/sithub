<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

function demo_unique_invite_code(mysqli $db): string
{
    for ($attempt = 0; $attempt < 30; $attempt++) {
        $code = (string)random_int(100000000000, 999999999999);
        $stmt = $db->prepare('SELECT id FROM shonu_subjects WHERE owncode=? LIMIT 1');
        if (!$stmt) {
            throw new RuntimeException('Invite-code validation is unavailable.');
        }
        $stmt->bind_param('s', $code);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        if (!$exists) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to create a unique invite code.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'create');
    try {
        if (!app_table_exists('demo') || !app_table_exists('shonu_subjects') || !app_table_exists('shonu_kaichila')) {
            throw new RuntimeException('The original demo, user or wallet table is missing.');
        }

        if ($action === 'create') {
            $mobile = preg_replace('/\D+/', '', (string)($_POST['mobile'] ?? ''));
            if (substr($mobile, 0, 2) === '91' && strlen($mobile) > 10) {
                $mobile = substr($mobile, 2);
            }
            $password = (string)($_POST['password'] ?? '');
            $inviter = trim((string)($_POST['inviter'] ?? ''));
            $balanceText = trim((string)($_POST['balance'] ?? app_setting('demo_starting_balance', '5000')));
            if (strlen($mobile) < 8 || strlen($mobile) > 15) {
                throw new RuntimeException('Enter a valid mobile number.');
            }
            if (strlen($password) < 6 || strlen($password) > 128) {
                throw new RuntimeException('Password must contain 6 to 128 characters.');
            }
            if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/', $balanceText)) {
                throw new RuntimeException('Enter a valid starting balance.');
            }
            $startingBalance = round((float)$balanceText, 2);

            $check = $conn->prepare('SELECT id FROM shonu_subjects WHERE mobile=? LIMIT 1');
            if (!$check) {
                throw new RuntimeException('User validation is unavailable.');
            }
            $check->bind_param('s', $mobile);
            $check->execute();
            $check->store_result();
            $exists = $check->num_rows > 0;
            $check->close();
            if ($exists) {
                throw new RuntimeException('This mobile number is already registered.');
            }

            $direct = $code1 = $code2 = $code3 = $code4 = $code5 = '';
            if ($inviter !== '') {
                $stmt = $conn->prepare('SELECT owncode,code,code1,code2,code3,code4 FROM shonu_subjects WHERE owncode=? LIMIT 1');
                if (!$stmt) {
                    throw new RuntimeException('Inviter validation is unavailable.');
                }
                $stmt->bind_param('s', $inviter);
                $stmt->execute();
                $stmt->bind_result($direct, $code1, $code2, $code3, $code4, $code5);
                if (!$stmt->fetch()) {
                    $stmt->close();
                    throw new RuntimeException('Inviter code was not found.');
                }
                $stmt->close();
            }

            $ownCode = demo_unique_invite_code($conn);
            $email = '';
            $passwordHash = app_password_value($conn, $password);
            $privacy = 'on';
            $userStatus = 1;
            $now = date('Y-m-d H:i:s');
            $source = 'admin-demo';
            $plainPassword = '';
            $nickname = 'Demo' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
            $zero = 0.0;

            $conn->begin_transaction();
            $stmt = $conn->prepare('INSERT INTO shonu_subjects(mobile,email,password,code,code1,code2,code3,code4,code5,owncode,privacy,status,createdate,ip,ishonup,pwd,shonullgnt,tnegaresunohs,codechorkamukala) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            if (!$stmt) {
                throw new RuntimeException('Demo user record could not be prepared.');
            }
            $stmt->bind_param('sssssssssssisssssss', $mobile, $email, $passwordHash, $direct, $code1, $code2, $code3, $code4, $code5, $ownCode, $privacy, $userStatus, $now, $source, $source, $plainPassword, $now, $source, $nickname);
            if (!$stmt->execute()) {
                $stmt->close();
                throw new RuntimeException('Demo user could not be created.');
            }
            $userId = (int)$stmt->insert_id;
            $stmt->close();

            $wallet = $conn->prepare('INSERT INTO shonu_kaichila(balakedara,motta,bonus,dinankavannuracisi) VALUES (?,?,?,?)');
            if (!$wallet) {
                throw new RuntimeException('Demo wallet could not be prepared.');
            }
            $wallet->bind_param('idds', $userId, $startingBalance, $zero, $now);
            if (!$wallet->execute()) {
                $wallet->close();
                throw new RuntimeException('Demo wallet could not be created.');
            }
            $wallet->close();

            if (app_column_exists('demo', 'sthiti')) {
                $active = 1;
                $demo = $conn->prepare('INSERT INTO demo(balakedara,motta,dinankavannuracisi,sthiti) VALUES (?,?,?,?)');
                if ($demo) {
                    $demo->bind_param('issi', $userId, $mobile, $now, $active);
                }
            } else {
                $demo = $conn->prepare('INSERT INTO demo(balakedara,motta,dinankavannuracisi) VALUES (?,?,?)');
                if ($demo) {
                    $demo->bind_param('iss', $userId, $mobile, $now);
                }
            }
            if (!$demo || !$demo->execute()) {
                if ($demo) {
                    $demo->close();
                }
                throw new RuntimeException('Demo marker could not be created.');
            }
            $demo->close();
            $conn->commit();
            admin_audit('demo_user_created', 'user', (string)$userId, ['mobile' => $mobile, 'starting_balance' => $startingBalance]);
            admin_flash('success', 'Demo user #' . $userId . ' created with ₹' . number_format($startingBalance, 2) . '.');
        } elseif ($action === 'set_status') {
            $userId = (int)($_POST['id'] ?? 0);
            $active = (int)($_POST['active'] ?? 0) === 1;
            if ($userId < 1 || !app_column_exists('demo', 'sthiti')) {
                throw new RuntimeException('Demo status control is unavailable.');
            }
            $status = $active ? 1 : 2;
            $stmt = $conn->prepare('UPDATE demo SET sthiti=? WHERE balakedara=?');
            if (!$stmt) {
                throw new RuntimeException('Demo status could not be prepared.');
            }
            $stmt->bind_param('ii', $status, $userId);
            $stmt->execute();
            if ($stmt->affected_rows < 1) {
                $stmt->close();
                throw new RuntimeException('Demo user was not found or already has that status.');
            }
            $stmt->close();
            admin_audit($active ? 'demo_user_activated' : 'demo_user_deactivated', 'user', (string)$userId);
            admin_flash('success', $active ? 'Demo mode activated.' : 'Demo mode deactivated.');
        } elseif ($action === 'set_balance') {
            $userId = (int)($_POST['id'] ?? 0);
            $balanceText = trim((string)($_POST['balance'] ?? ''));
            if ($userId < 1 || !preg_match('/^\d{1,9}(?:\.\d{1,2})?$/', $balanceText)) {
                throw new RuntimeException('User ID or balance is invalid.');
            }
            $balance = round((float)$balanceText, 2);
            $stmt = $conn->prepare('UPDATE shonu_kaichila k INNER JOIN demo d ON d.balakedara=k.balakedara SET k.motta=? WHERE k.balakedara=?');
            if (!$stmt) {
                throw new RuntimeException('Balance update could not be prepared.');
            }
            $stmt->bind_param('di', $balance, $userId);
            $stmt->execute();
            if ($stmt->affected_rows < 1) {
                $verify = $conn->prepare('SELECT k.balakedara FROM shonu_kaichila k INNER JOIN demo d ON d.balakedara=k.balakedara WHERE k.balakedara=? LIMIT 1');
                $verify->bind_param('i', $userId);
                $verify->execute();
                $verify->store_result();
                $found = $verify->num_rows === 1;
                $verify->close();
                if (!$found) {
                    $stmt->close();
                    throw new RuntimeException('Demo wallet was not found.');
                }
            }
            $stmt->close();
            admin_audit('demo_balance_set', 'user', (string)$userId, ['balance' => $balance]);
            admin_flash('success', 'Demo wallet set to ₹' . number_format($balance, 2) . '.');
        } else {
            throw new RuntimeException('Unknown demo-user action.');
        }
    } catch (Throwable $error) {
        try {
            $conn->rollback();
        } catch (Throwable $ignored) {
        }
        admin_flash('error', $error->getMessage());
    }
    header('Location: demouser.php');
    exit;
}

$rows = [];
if (app_table_exists('demo') && app_table_exists('shonu_subjects')) {
    $statusSelect = app_column_exists('demo', 'sthiti') ? 'd.sthiti' : '1 AS sthiti';
    $dateSelect = app_column_exists('demo', 'dinankavannuracisi') ? 'd.dinankavannuracisi' : "'' AS dinankavannuracisi";
    $sql = 'SELECT d.balakedara,' . $statusSelect . ',' . $dateSelect . ',s.mobile,s.codechorkamukala,s.status,COALESCE(k.motta,0) AS wallet FROM demo d LEFT JOIN shonu_subjects s ON s.id=d.balakedara LEFT JOIN shonu_kaichila k ON k.balakedara=d.balakedara ORDER BY d.balakedara DESC LIMIT 250';
    $result = $conn->query($sql);
    while ($result && ($row = $result->fetch_assoc())) {
        $rows[] = $row;
    }
}
$activeCount = count(array_filter($rows, static fn(array $row): bool => (int)$row['sthiti'] === 1));
$defaultBalance = max(0, (float)app_setting('demo_starting_balance', '5000'));
admin_page_header('Demo User Studio', 'users');
?>
<div class="hero-strip">
  <article class="card hero-card"><h2>Controlled demo accounts for safe previews</h2><p>Create isolated demo users, choose their opening wallet, attach an optional inviter, activate or pause demo behavior, and adjust test balance without exposing passwords.</p><div class="hero-actions"><a class="btn secondary" href="users_center.php"><?= admin_svg_icon('users') ?> Real user manager</a><a class="btn secondary" href="pro_settings.php"><?= admin_svg_icon('settings') ?> Demo defaults</a></div></article>
  <article class="card live-mini"><h3>Demo environment</h3><div class="live-stat"><strong><?= number_format($activeCount) ?></strong><span><?= number_format(count($rows)) ?> total accounts</span></div><div class="health-item" style="margin-top:18px"><span>Default opening wallet</span><span class="pill enabled">₹<?= number_format($defaultBalance, 2) ?></span></div></article>
</div>
<div class="grid demo-studio-grid" style="grid-template-columns:minmax(310px,.68fr) minmax(0,1.45fr);align-items:start">
  <form method="post" class="card form-card" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>">
    <input type="hidden" name="action" value="create">
    <div class="panel-head"><div><h2><?= admin_svg_icon('plus') ?> Create demo account</h2><p>Credentials are stored only in the legacy-compatible hash field.</p></div></div>
    <div class="field"><label>Mobile number</label><input name="mobile" inputmode="numeric" minlength="8" maxlength="15" required placeholder="10-digit mobile"></div>
    <div class="field" style="margin-top:12px"><label>Initial password</label><input type="password" name="password" minlength="6" maxlength="128" required autocomplete="new-password" placeholder="At least 6 characters"></div>
    <div class="field" style="margin-top:12px"><label>Opening wallet (₹)</label><input type="number" name="balance" min="0" max="999999999" step="0.01" value="<?= admin_h(number_format($defaultBalance, 2, '.', '')) ?>" required></div>
    <div class="field" style="margin-top:12px"><label>Inviter own code (optional)</label><input name="inviter" inputmode="numeric" maxlength="20" placeholder="Verified referral code"></div>
    <button class="btn" type="submit" style="margin-top:15px"><?= admin_svg_icon('plus') ?> Create secure demo</button>
  </form>
  <section class="card panel">
    <div class="panel-head"><div><h2>Demo accounts</h2><p>Showing the newest <?= number_format(count($rows)) ?> records.</p></div><span class="pill <?= $activeCount ? 'enabled' : 'warning' ?>"><?= $activeCount ? 'Active environment' : 'No active demos' ?></span></div>
    <div class="table-wrap"><table><thead><tr><th>User</th><th>Wallet</th><th>Demo status</th><th>Controls</th></tr></thead><tbody>
    <?php if (!$rows): ?><tr><td colspan="4" class="empty">No demo users found.</td></tr><?php endif; ?>
    <?php foreach ($rows as $row): $isActive = (int)$row['sthiti'] === 1; ?>
      <tr>
        <td><strong>#<?= (int)$row['balakedara'] ?> · <?= admin_h($row['mobile'] ?: 'Missing profile') ?></strong><br><small><?= admin_h($row['codechorkamukala'] ?: 'Demo member') ?> · <?= admin_h($row['dinankavannuracisi'] ?: 'Legacy record') ?></small></td>
        <td><strong>₹<?= number_format((float)$row['wallet'], 2) ?></strong><br><small>User <?= (int)$row['status'] === 1 ? 'login active' : 'login blocked' ?></small></td>
        <td><span class="pill <?= $isActive ? 'enabled' : 'disabled' ?>"><?= $isActive ? 'Active' : 'Paused' ?></span></td>
        <td>
          <div class="demo-actions">
            <form method="post" class="actions"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="set_status"><input type="hidden" name="id" value="<?= (int)$row['balakedara'] ?>"><input type="hidden" name="active" value="<?= $isActive ? '0' : '1' ?>"><button class="btn secondary" type="submit"><?= admin_svg_icon($isActive ? 'ban' : 'check') ?> <?= $isActive ? 'Pause' : 'Activate' ?></button></form>
            <form method="post" class="actions"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="set_balance"><input type="hidden" name="id" value="<?= (int)$row['balakedara'] ?>"><input class="input" type="number" name="balance" min="0" max="999999999" step="0.01" value="<?= admin_h(number_format((float)$row['wallet'], 2, '.', '')) ?>" aria-label="New wallet balance" required><button class="btn" type="submit"><?= admin_svg_icon('wallet') ?> Set</button></form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </section>
</div>
<style>.panel-head h2{display:flex;align-items:center;gap:9px}.panel-head h2 svg{width:20px;height:20px;color:#67e8f9}.demo-actions{display:grid;gap:8px;min-width:240px}.demo-actions .actions{flex-wrap:nowrap}.demo-actions .input{min-width:115px;max-width:145px}@media(max-width:1050px){.demo-studio-grid{grid-template-columns:1fr!important}}@media(max-width:620px){.demo-actions{min-width:190px}.demo-actions .actions{flex-wrap:wrap}}</style>
<?php admin_page_footer(); ?>
