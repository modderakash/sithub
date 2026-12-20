<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

function gift_generate_serial(int $length = 32): string
{
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $out = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $out .= $chars[random_int(0, $max)];
    }
    return $out;
}

$generatedSerials = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'generate');

    if ($action === 'delete') {
        $serial = trim((string)($_POST['delete_serial'] ?? ''));
        if ($serial === '') {
            admin_flash('error', 'Gift code is missing.');
        } else {
            $stmt = $conn->prepare('DELETE FROM hodike_nirvahaka WHERE enserie = ?');
            if (!$stmt) {
                admin_flash('error', 'Unable to prepare delete request.');
            } else {
                $stmt->bind_param('s', $serial);
                $stmt->execute();
                $deleted = $stmt->affected_rows;
                $stmt->close();
                admin_audit('gift_code_deleted', 'gift_code', $serial);
                admin_flash($deleted > 0 ? 'success' : 'error', $deleted > 0 ? 'Gift code deleted.' : 'Gift code was not found.');
            }
        }
        header('Location: addgiftcode.php');
        exit;
    }

    $maxSerials = max(1, (int)($_POST['maxserials'] ?? 0));
    $maxUsers = max(1, (int)($_POST['maxusers'] ?? 0));
    $price = (float)($_POST['price'] ?? 0);
    $remark = trim((string)($_POST['remark'] ?? ''));

    if ($maxSerials > 50) {
        admin_flash('error', 'A maximum of 50 gift codes can be generated at once.');
        header('Location: addgiftcode.php');
        exit;
    }
    if ($price <= 0) {
        admin_flash('error', 'Gift value must be greater than zero.');
        header('Location: addgiftcode.php');
        exit;
    }

    $createdAt = date('Y-m-d H:i');
    $totalUsers = 0;
    $status = 1;
    $stmt = $conn->prepare('INSERT INTO hodike_nirvahaka (enserie, utilisateurmax, prix, nombredutilisateurs, creerunrendezvous, shonu, remark) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        admin_flash('error', 'Unable to prepare the gift-code generator.');
        header('Location: addgiftcode.php');
        exit;
    }

    try {
        $conn->begin_transaction();
        for ($i = 0; $i < $maxSerials; $i++) {
            $serial = gift_generate_serial();
            $stmt->bind_param('sidisis', $serial, $maxUsers, $price, $totalUsers, $createdAt, $status, $remark);
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error ?: 'Gift code insert failed.');
            }
            $generatedSerials[] = $serial;
        }
        $conn->commit();
        admin_audit('gift_codes_generated', 'gift_code', null, ['count' => count($generatedSerials), 'value' => $price, 'max_users' => $maxUsers]);
    } catch (Throwable $e) {
        $conn->rollback();
        $generatedSerials = [];
        error_log('[gift codes] ' . $e->getMessage());
        admin_flash('error', 'Gift codes could not be generated. Please check the database table and try again.');
    }
    $stmt->close();
}

$limit = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalRecords = (int)admin_table_scalar('hodike_nirvahaka', 'SELECT COUNT(*) FROM hodike_nirvahaka', 0);
$totalPages = max(1, (int)ceil($totalRecords / $limit));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;
$history = [];
if (app_table_exists('hodike_nirvahaka')) {
    $result = $conn->query("SELECT enserie, utilisateurmax, prix, nombredutilisateurs, creerunrendezvous, shonu, remark FROM hodike_nirvahaka ORDER BY creerunrendezvous DESC LIMIT {$limit} OFFSET {$offset}");
    if ($result) {
        while ($row = $result->fetch_assoc()) $history[] = $row;
    }
}

admin_page_header('Gift Code Manager', 'giftcode');
?>
<div class="hero-strip">
  <div class="card hero-card">
    <h2>Generate controlled promotional gift codes</h2>
    <p>Create up to 50 codes per batch, set redemption limits and value, then review or revoke issued codes from the same secure screen.</p>
  </div>
  <div class="card live-mini">
    <h3>Issued codes</h3>
    <div class="live-stat"><strong><?= number_format($totalRecords) ?></strong><span>Total records</span></div>
  </div>
</div>

<?php if ($generatedSerials): ?>
<div class="alert success"><strong><?= count($generatedSerials) ?> gift codes generated.</strong> Copy them before leaving this page.</div>
<div class="card form-card" style="margin-bottom:16px">
  <div class="panel-head"><div><h2>New gift codes</h2><p>One code per line for quick distribution.</p></div><button class="btn secondary" type="button" id="copyCodes">Copy all</button></div>
  <textarea class="input" id="generatedCodes" rows="7" readonly><?= admin_h(implode("\n", $generatedSerials)) ?></textarea>
</div>
<?php endif; ?>

<div class="grid" style="grid-template-columns:minmax(320px,.8fr) minmax(0,1.5fr);align-items:start">
  <form class="card form-card" method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>">
    <input type="hidden" name="action" value="generate">
    <div class="panel-head"><div><h2>Create batch</h2><p>All fields are validated before database insertion.</p></div><span class="badge">Max 50 / batch</span></div>
    <div class="form-grid">
      <div class="field"><label>Number of codes</label><input type="number" name="maxserials" min="1" max="50" value="1" required></div>
      <div class="field"><label>Maximum users per code</label><input type="number" name="maxusers" min="1" value="1" required></div>
      <div class="field"><label>Gift value</label><input type="number" name="price" min="0.01" step="0.01" required></div>
      <div class="field"><label>Remark</label><input type="text" name="remark" maxlength="255" placeholder="Campaign or internal note"></div>
    </div>
    <div class="actions" style="margin-top:15px"><button class="btn" type="submit"><i class="fa-solid fa-gift"></i> Generate codes</button></div>
  </form>

  <div class="card panel">
    <div class="panel-head"><div><h2>Generated code history</h2><p>Page <?= $page ?> of <?= $totalPages ?> · <?= number_format($totalRecords) ?> total</p></div></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Code</th><th>Max users</th><th>Value</th><th>Used</th><th>Created</th><th>Remark</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$history): ?><tr><td colspan="7" class="empty">No gift codes found.</td></tr><?php endif; ?>
        <?php foreach ($history as $row): ?>
          <tr>
            <td><code><?= admin_h($row['enserie']) ?></code></td>
            <td><?= (int)$row['utilisateurmax'] ?></td>
            <td>₹<?= number_format((float)$row['prix'], 2) ?></td>
            <td><?= (int)$row['nombredutilisateurs'] ?></td>
            <td><?= admin_h($row['creerunrendezvous']) ?></td>
            <td><?= admin_h($row['remark'] ?? '') ?></td>
            <td>
              <form method="post" onsubmit="return confirm('Delete this gift code?')">
                <input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="delete_serial" value="<?= admin_h($row['enserie']) ?>">
                <button class="btn danger" type="submit"><i class="fa-solid fa-trash"></i> Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?><div class="actions" style="margin-top:14px">
      <?php if ($page > 1): ?><a class="btn secondary" href="?page=<?= $page - 1 ?>">← Previous</a><?php endif; ?>
      <span class="pill">Page <?= $page ?> / <?= $totalPages ?></span>
      <?php if ($page < $totalPages): ?><a class="btn secondary" href="?page=<?= $page + 1 ?>">Next →</a><?php endif; ?>
    </div><?php endif; ?>
  </div>
</div>
<script>
document.getElementById('copyCodes')?.addEventListener('click', async function(){
  const el=document.getElementById('generatedCodes');
  try{await navigator.clipboard.writeText(el.value);this.textContent='Copied ✓';setTimeout(()=>this.textContent='Copy all',1500)}catch(e){el.select();document.execCommand('copy')}
});
</script>
<style>@media(max-width:900px){.pro-content>.grid[style*="grid-template-columns"]{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
