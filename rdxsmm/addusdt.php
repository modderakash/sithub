<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$tableReady = app_table_exists('deyyamrici');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'add');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if (!$tableReady) throw new RuntimeException('The legacy USDT account table (deyyamrici) is missing.');
        if ($action === 'add') {
            $address = trim((string)($_POST['address'] ?? ''));
            if (!preg_match('/^T[1-9A-HJ-NP-Za-km-z]{33}$/', $address)) throw new RuntimeException('Enter a valid TRC20 wallet address.');
            $stmt = $conn->prepare('SELECT shonu FROM deyyamrici WHERE maulya=? LIMIT 1');
            $stmt->bind_param('s', $address);
            $stmt->execute();
            $stmt->store_result();
            $exists = $stmt->num_rows > 0;
            $stmt->close();
            if ($exists) throw new RuntimeException('This TRC20 address is already configured.');
            $activeResult = $conn->query('SELECT COUNT(*) FROM deyyamrici WHERE sthiti=1');
            $activeRow = $activeResult ? $activeResult->fetch_row() : [0];
            $activate = isset($_POST['activate']) || (int)($activeRow[0] ?? 0) === 0 ? 1 : 0;
            $conn->begin_transaction();
            if ($activate) $conn->query('UPDATE deyyamrici SET sthiti=0 WHERE sthiti=1');
            $stmt = $conn->prepare('INSERT INTO deyyamrici (maulya,sthiti) VALUES (?,?)');
            if (!$stmt) throw new RuntimeException('Unable to prepare the USDT address.');
            $stmt->bind_param('si', $address, $activate);
            if (!$stmt->execute()) throw new RuntimeException('USDT address could not be saved.');
            $id = (int)$stmt->insert_id;
            $stmt->close();
            $conn->commit();
            admin_audit('usdt_account.added', 'usdt_account', (string)$id, ['active'=>$activate]);
            admin_flash('success', 'USDT address added' . ($activate ? ' and activated.' : '.'));
        } elseif ($action === 'activate' && $id > 0) {
            $conn->begin_transaction();
            $conn->query('UPDATE deyyamrici SET sthiti=0 WHERE sthiti=1');
            $stmt = $conn->prepare('UPDATE deyyamrici SET sthiti=1 WHERE shonu=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) throw new RuntimeException('USDT address was not found or is already active.');
            $stmt->close();
            $conn->commit();
            admin_audit('usdt_account.activated', 'usdt_account', (string)$id);
            admin_flash('success', 'Active USDT address updated.');
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $conn->prepare('DELETE FROM deyyamrici WHERE shonu=? AND sthiti=0');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $deleted = $stmt->affected_rows === 1;
            $stmt->close();
            if (!$deleted) throw new RuntimeException('Active USDT address cannot be deleted. Activate another address first.');
            admin_audit('usdt_account.deleted', 'usdt_account', (string)$id);
            admin_flash('success', 'Inactive USDT address deleted.');
        }
    } catch (Throwable $error) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        admin_flash('error', $error->getMessage());
    }
    header('Location: addusdt.php');
    exit;
}

$rows = [];
if ($tableReady) {
    $result = $conn->query('SELECT shonu,maulya,sthiti FROM deyyamrici ORDER BY sthiti DESC,shonu DESC');
    while ($result && ($row = $result->fetch_assoc())) $rows[] = $row;
}
$activeCount = count(array_filter($rows, static fn($row)=>(int)$row['sthiti']===1));
admin_page_header('USDT Account Manager', 'payments');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Configure the active TRC20 payment address</h2><p>The USDT checkout uses the address marked Active. Every address is validated before it is saved.</p></div><div class="card live-mini"><h3>Payment readiness</h3><div class="live-stat"><strong><?= $activeCount?'Ready':'Setup required' ?></strong><span><?= count($rows) ?> configured address(es)</span></div></div></div>
<?php if (!$tableReady): ?><div class="alert error">The original database table <code>deyyamrici</code> is missing.</div><?php endif; ?>
<div class="grid" style="grid-template-columns:minmax(330px,.7fr) minmax(0,1.3fr);align-items:start"><form method="post" class="card form-card"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="add"><div class="panel-head"><div><h2>Add TRC20 address</h2><p>Addresses must start with T and contain 34 valid Base58 characters.</p></div></div><div class="field"><label>USDT wallet address</label><input name="address" maxlength="34" required placeholder="T..."></div><label style="display:flex;gap:9px;align-items:center;margin:14px 0"><input type="checkbox" name="activate" value="1" checked> Activate immediately</label><button class="btn" type="submit" <?= $tableReady?'':'disabled' ?>><?= admin_svg_icon('plus') ?> Add address</button></form>
<div class="card panel"><div class="panel-head"><div><h2>Configured addresses</h2><p>Only one TRC20 address can be active.</p></div></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Address</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="4" class="empty">No USDT addresses configured.</td></tr><?php endif; ?><?php foreach ($rows as $row): $active=(int)$row['sthiti']===1; ?><tr><td>#<?= (int)$row['shonu'] ?></td><td><code><?= admin_h($row['maulya']) ?></code></td><td><span class="pill <?= $active?'enabled':'disabled' ?>"><?= $active?'Active':'Inactive' ?></span></td><td><?php if ($active): ?><span class="pill enabled">Used by checkout</span><?php else: ?><form method="post" class="actions"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['shonu'] ?>"><button class="btn good" name="action" value="activate">Activate</button><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this inactive address?')">Delete</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<style>@media(max-width:850px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
