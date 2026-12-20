<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$tableReady = app_table_exists('tbl_pg');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    try {
        if (!$tableReady) throw new RuntimeException('The payment-rate table (tbl_pg) is missing.');
        $raw = trim((string)($_POST['rate'] ?? ''));
        if (!preg_match('/^\d{1,6}(?:\.\d{1,4})?$/', $raw)) throw new RuntimeException('Enter a valid USDT rate.');
        $rate = round((float)$raw, 4);
        if ($rate < 0.01 || $rate > 100000) throw new RuntimeException('USDT rate must be between 0.01 and 100,000.');
        $stmt = $conn->prepare("UPDATE tbl_pg SET rate=? WHERE value='usdt'");
        if (!$stmt) throw new RuntimeException('Unable to prepare the rate update.');
        $stmt->bind_param('d', $rate);
        $stmt->execute();
        $stmt->close();
        admin_audit('usdt_rate.updated', 'payment_rate', 'usdt', ['rate'=>$rate]);
        admin_flash('success', 'USDT conversion rate updated.');
    } catch (Throwable $error) {
        admin_flash('error', $error->getMessage());
    }
    header('Location: usdtkids.php');
    exit;
}

$currentRate = null;
if ($tableReady) {
    $result = $conn->query("SELECT rate FROM tbl_pg WHERE value='usdt' LIMIT 1");
    $row = $result ? $result->fetch_assoc() : null;
    if ($row && is_numeric($row['rate'])) $currentRate = (float)$row['rate'];
}
admin_page_header('USDT Conversion Rate', 'payments');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Control the USDT conversion rate</h2><p>Set the INR conversion value used by compatible payment and wallet screens. Changes are validated and audited.</p></div><div class="card live-mini"><h3>Current rate</h3><div class="live-stat"><strong><?= $currentRate!==null?'₹'.number_format($currentRate,4):'Not set' ?></strong><span>per USDT</span></div></div></div>
<div class="card form-card" style="max-width:620px"><div class="panel-head"><div><h2>Update rate</h2><p>Use up to four decimal places.</p></div></div><?php if (!$tableReady): ?><div class="alert error">The original <code>tbl_pg</code> table is missing.</div><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><div class="field"><label>INR value for 1 USDT</label><input type="number" name="rate" min="0.01" max="100000" step="0.0001" value="<?= admin_h($currentRate!==null?$currentRate:'') ?>" required></div><button class="btn" type="submit" <?= $tableReady?'':'disabled' ?>><?= admin_svg_icon('check') ?> Save conversion rate</button></form></div>
<?php admin_page_footer(); ?>
