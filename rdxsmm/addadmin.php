<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

function admin_account_password_value(mysqli $db, string $plain): string
{
    return app_password_value($db, $plain, 'nirvahaka_shonu', 'guptapada');
}

$permissionLabels = [
    'dashboard'=>'Dashboard & reports', 'users'=>'Users & agents', 'wingomanager'=>'WinGo',
    'trxwingomanager'=>'TRX WinGo', 'k3manager'=>'K3', '5dmanager'=>'5D',
    'motoracingmanager'=>'Moto Racing', 'finance'=>'Finance', 'support'=>'Support & live chat',
    'managegame'=>'System & rewards',
];

function admin_account_posted_permissions(): array
{
    $values = [];
    foreach (admin_permission_keys() as $key) {
        $values[$key] = isset($_POST[$key]) ? 1 : 0;
    }
    return $values;
}

function admin_account_store_permissions(mysqli $db, int $adminId, array $permissions): void
{
    $sql = 'INSERT INTO app_admin_permissions (admin_id,dashboard,users,wingomanager,trxwingomanager,k3manager,`5dmanager`,motoracingmanager,finance,support,managegame,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE dashboard=VALUES(dashboard),users=VALUES(users),wingomanager=VALUES(wingomanager),trxwingomanager=VALUES(trxwingomanager),k3manager=VALUES(k3manager),`5dmanager`=VALUES(`5dmanager`),motoracingmanager=VALUES(motoracingmanager),finance=VALUES(finance),support=VALUES(support),managegame=VALUES(managegame),updated_at=NOW()';
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new RuntimeException('Unable to save administrator permissions.');
    $stmt->bind_param(
        'iiiiiiiiiii', $adminId, $permissions['dashboard'], $permissions['users'],
        $permissions['wingomanager'], $permissions['trxwingomanager'], $permissions['k3manager'],
        $permissions['5dmanager'], $permissions['motoracingmanager'], $permissions['finance'],
        $permissions['support'], $permissions['managegame']
    );
    if (!$stmt->execute()) {
        $stmt->close();
        throw new RuntimeException('Administrator permissions could not be saved.');
    }
    $stmt->close();
}

$currentAdminId = (int)($_SESSION['unohs'] ?? 0);
$canManageAdmins = admin_permission_can('managegame');
if (!$canManageAdmins) {
    http_response_code(403);
    admin_page_header('Admin Accounts', 'admins');
    echo '<div class="alert error">You do not have permission to manage administrator accounts.</div>';
    admin_page_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'create');
    try {
        if ($action === 'create') {
            $username = trim((string)($_POST['username'] ?? ''));
            $displayName = trim((string)($_POST['display_name'] ?? $username));
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['confirm_password'] ?? '');
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) throw new RuntimeException('Username must be 3–50 letters, numbers, dots, dashes or underscores.');
            $displayLength = function_exists('mb_strlen') ? mb_strlen($displayName, 'UTF-8') : strlen($displayName);
            if ($displayLength < 2 || $displayLength > 80) throw new RuntimeException('Enter a valid display name.');
            if (strlen($password) < 8 || strlen($password) > 200 || !hash_equals($password, $confirm)) throw new RuntimeException('Passwords must match and contain at least 8 characters.');

            $stmt = $conn->prepare('SELECT unohs FROM nirvahaka_shonu WHERE nirvahaka_hesaru=? LIMIT 1');
            if (!$stmt) throw new RuntimeException('Unable to validate the username.');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $stmt->store_result();
            $exists = $stmt->num_rows > 0;
            $stmt->close();
            if ($exists) throw new RuntimeException('That administrator username already exists.');

            $hash = admin_account_password_value($conn, $password);
            $permissions = admin_account_posted_permissions();
            if (!in_array(1, $permissions, true)) throw new RuntimeException('Assign at least one module to this administrator.');
            $status = 1;
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare('INSERT INTO nirvahaka_shonu (hesaru,nirvahaka_hesaru,guptapada,sthiti,dashboard,wingomanager,k3manager,`5dmanager`,finance,managegame) VALUES (?,?,?,?,?,?,?,?,?,?)');
                if (!$stmt) throw new RuntimeException('Unable to prepare the administrator account.');
                $stmt->bind_param('sssiiiiiii', $displayName, $username, $hash, $status, $permissions['dashboard'], $permissions['wingomanager'], $permissions['k3manager'], $permissions['5dmanager'], $permissions['finance'], $permissions['managegame']);
                if (!$stmt->execute()) throw new RuntimeException('Administrator account could not be created.');
                $newId = (int)$stmt->insert_id;
                $stmt->close();
                admin_account_store_permissions($conn, $newId, $permissions);
                $conn->commit();
            } catch (Throwable $createError) {
                $conn->rollback();
                throw $createError;
            }
            admin_audit('admin.account.created', 'admin', (string)$newId, ['username'=>$username]);
            admin_flash('success', 'Administrator account created.');
        } elseif ($action === 'permissions') {
            $targetId = (int)($_POST['admin_id'] ?? 0);
            if ($targetId < 2 || $targetId === $currentAdminId) throw new RuntimeException('Primary and current administrator roles are protected here.');
            $target = $conn->prepare('SELECT unohs FROM nirvahaka_shonu WHERE unohs=? AND unohs<>1 LIMIT 1');
            if (!$target) throw new RuntimeException('Unable to validate the administrator account.');
            $target->bind_param('i', $targetId);
            $target->execute();
            $target->store_result();
            $targetExists = $target->num_rows === 1;
            $target->close();
            if (!$targetExists) throw new RuntimeException('Administrator account was not found.');
            $permissions = admin_account_posted_permissions();
            if (!in_array(1, $permissions, true)) throw new RuntimeException('Assign at least one module or disable the account instead.');
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare('UPDATE nirvahaka_shonu SET dashboard=?,wingomanager=?,k3manager=?,`5dmanager`=?,finance=?,managegame=? WHERE unohs=? AND unohs<>1');
                if (!$stmt) throw new RuntimeException('Unable to update legacy role flags.');
                $stmt->bind_param('iiiiiii', $permissions['dashboard'], $permissions['wingomanager'], $permissions['k3manager'], $permissions['5dmanager'], $permissions['finance'], $permissions['managegame'], $targetId);
                if (!$stmt->execute()) throw new RuntimeException('Administrator role could not be updated.');
                $stmt->close();
                admin_account_store_permissions($conn, $targetId, $permissions);
                $conn->commit();
            } catch (Throwable $roleError) {
                $conn->rollback();
                throw $roleError;
            }
            admin_audit('admin.account.permissions', 'admin', (string)$targetId, $permissions);
            admin_flash('success', 'Administrator permissions updated. New access applies on the next request.');
        } elseif ($action === 'status') {
            $targetId = (int)($_POST['admin_id'] ?? 0);
            $newStatus = (int)($_POST['status'] ?? 0) === 1 ? 1 : 0;
            if ($targetId < 1 || $targetId === 1 || $targetId === $currentAdminId) throw new RuntimeException('The primary or current administrator cannot be disabled here.');
            $stmt = $conn->prepare('UPDATE nirvahaka_shonu SET sthiti=? WHERE unohs=?');
            if (!$stmt) throw new RuntimeException('Unable to update the administrator.');
            $stmt->bind_param('ii', $newStatus, $targetId);
            $stmt->execute();
            $changed = $stmt->affected_rows;
            $stmt->close();
            if ($changed !== 1) throw new RuntimeException('Administrator was not found or already has that status.');
            admin_audit('admin.account.status', 'admin', (string)$targetId, ['status'=>$newStatus]);
            admin_flash('success', $newStatus ? 'Administrator enabled.' : 'Administrator disabled.');
        }
    } catch (Throwable $error) {
        admin_flash('error', $error->getMessage());
    }
    header('Location: addadmin.php');
    exit;
}

$admins = [];
try {
    $sql = 'SELECT n.unohs,n.hesaru,n.nirvahaka_hesaru,n.sthiti,COALESCE(p.dashboard,n.dashboard,0) dashboard,COALESCE(p.users,n.managegame,0) users,COALESCE(p.wingomanager,n.wingomanager,0) wingomanager,COALESCE(p.trxwingomanager,n.wingomanager,0) trxwingomanager,COALESCE(p.k3manager,n.k3manager,0) k3manager,COALESCE(p.`5dmanager`,n.`5dmanager`,0) `5dmanager`,COALESCE(p.motoracingmanager,n.managegame,0) motoracingmanager,COALESCE(p.finance,n.finance,0) finance,COALESCE(p.support,n.managegame,0) support,COALESCE(p.managegame,n.managegame,0) managegame FROM nirvahaka_shonu n LEFT JOIN app_admin_permissions p ON p.admin_id=n.unohs ORDER BY n.unohs ASC';
    $result = $conn->query($sql);
    while ($result && ($row = $result->fetch_assoc())) {
        if ((int)$row['unohs'] === 1) foreach (admin_permission_keys() as $key) $row[$key] = 1;
        $admins[] = $row;
    }
} catch (Throwable $error) {
    try {
        $result = $conn->query('SELECT unohs,hesaru,nirvahaka_hesaru,sthiti,dashboard,wingomanager,k3manager,`5dmanager`,finance,managegame FROM nirvahaka_shonu ORDER BY unohs ASC');
        while ($result && ($row = $result->fetch_assoc())) {
            $row['users']=$row['managegame'];$row['trxwingomanager']=$row['wingomanager'];$row['motoracingmanager']=$row['managegame'];$row['support']=$row['managegame'];
            if ((int)$row['unohs'] === 1) foreach (admin_permission_keys() as $key) $row[$key] = 1;
            $admins[] = $row;
        }
    } catch (Throwable $fallbackError) {
        admin_flash('error', 'Administrator accounts could not be loaded.');
    }
}

admin_page_header('Administrator Accounts', 'admins');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Secure administrator access and permissions</h2><p>Create separate administrator identities, assign operational access and disable accounts without sharing the primary credentials.</p></div><div class="card live-mini"><h3>Administrators</h3><div class="live-stat"><strong><?= count($admins) ?></strong><span><?= count(array_filter($admins, static fn($a)=>(int)$a['sthiti']===1)) ?> currently active</span></div></div></div>
<div class="grid" style="grid-template-columns:minmax(330px,.8fr) minmax(0,1.35fr);align-items:start">
  <form method="post" class="card form-card" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="create">
    <div class="panel-head"><div><h2>Add administrator</h2><p>Use a unique identity and a strong password.</p></div></div>
    <div class="field"><label>Display name</label><input name="display_name" maxlength="80" required placeholder="Operations Manager"></div>
    <div class="field"><label>Username</label><input name="username" maxlength="50" autocomplete="username" required placeholder="ops.manager"></div>
    <div class="form-grid"><div class="field"><label>Password</label><input type="password" name="password" minlength="8" maxlength="200" autocomplete="new-password" required></div><div class="field"><label>Confirm password</label><input type="password" name="confirm_password" minlength="8" maxlength="200" autocomplete="new-password" required></div></div>
    <div class="field"><label>Permissions</label><div class="permission-grid">
      <?php foreach ($permissionLabels as $key=>$label): ?><label><input type="checkbox" name="<?= admin_h($key) ?>" value="1" checked> <?= admin_h($label) ?></label><?php endforeach; ?>
    </div></div>
    <button class="btn" type="submit"><?= admin_svg_icon('plus') ?> Create administrator</button>
  </form>
  <div class="card panel"><div class="panel-head"><div><h2>Administrator directory</h2><p>The primary account and your current session are protected from accidental disabling.</p></div></div><div class="table-wrap"><table><thead><tr><th>Account</th><th>Access</th><th>Status</th><th>Action</th></tr></thead><tbody>
  <?php if (!$admins): ?><tr><td colspan="4" class="empty">No administrator accounts were found.</td></tr><?php endif; ?>
  <?php foreach ($admins as $admin): $id=(int)$admin['unohs']; $enabled=(int)$admin['sthiti']===1; ?>
    <tr><td><strong><?= admin_h($admin['hesaru'] ?: $admin['nirvahaka_hesaru']) ?></strong><br><small>@<?= admin_h($admin['nirvahaka_hesaru']) ?> · ID <?= $id ?></small></td><td><?php if($id===1): ?><span class="pill enabled">Full control · primary</span><?php else: ?><form method="post" class="role-editor"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="permissions"><input type="hidden" name="admin_id" value="<?= $id ?>"><div class="role-checks"><?php foreach($permissionLabels as $key=>$label): ?><label><input type="checkbox" name="<?=admin_h($key)?>" value="1" <?=((int)($admin[$key]??0)===1)?'checked':''?> <?=($id===$currentAdminId)?'disabled':''?>><?=admin_h($label)?></label><?php endforeach; ?></div><?php if($id!==$currentAdminId): ?><button class="btn secondary role-save" type="submit"><?=admin_svg_icon('check')?> Save role</button><?php endif; ?></form><?php endif; ?></td><td><span class="pill <?= $enabled?'enabled':'danger' ?>"><?= $enabled?'Active':'Disabled' ?></span></td><td><?php if ($id===1 || $id===$currentAdminId): ?><span class="pill">Protected</span><?php else: ?><form method="post"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="admin_id" value="<?= $id ?>"><input type="hidden" name="status" value="<?= $enabled?0:1 ?>"><button class="btn <?= $enabled?'danger':'good' ?>" type="submit" onclick="return confirm('Change this administrator status?')"><?= $enabled?'Disable':'Enable' ?></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
</div>
<style>.permission-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px;padding:12px;border:1px solid var(--admin-border);border-radius:13px;background:rgba(15,23,42,.3)}.permission-grid label{display:flex;gap:8px;align-items:center;font-size:12px}.role-editor{min-width:330px}.role-checks{display:grid;grid-template-columns:repeat(2,minmax(130px,1fr));gap:6px 10px}.role-checks label{display:flex;align-items:center;gap:6px;color:var(--admin-muted);font-size:10px}.role-save{margin-top:9px;padding:7px 10px!important;font-size:10px!important}@media(max-width:900px){.pro-content>.grid{grid-template-columns:1fr!important}.role-editor{min-width:280px}}@media(max-width:480px){.permission-grid,.role-checks{grid-template-columns:1fr}.role-editor{min-width:190px}}</style>
<?php admin_page_footer(); ?>
