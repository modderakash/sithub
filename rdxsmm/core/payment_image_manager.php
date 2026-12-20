<?php

function admin_payment_image_page(string $table, string $folder, string $title, string $description): void
{
    global $conn;
    $allowed = [
        'images' => 'images',
        'images_usdt' => 'images_usdt',
    ];
    if (!isset($allowed[$table]) || $allowed[$table] !== $folder) {
        throw new RuntimeException('Invalid payment image configuration.');
    }
    $page = basename((string)($_SERVER['PHP_SELF'] ?? ''));
    $tableReady = app_table_exists($table);
    $directory = dirname(__DIR__, 2) . '/' . $folder;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        admin_verify_csrf();
        $action = (string)($_POST['action'] ?? 'upload');
        try {
            if (!$tableReady) throw new RuntimeException('The payment image table is missing. Import the original database first.');
            if ($action === 'upload') {
                $file = $_FILES['image'] ?? null;
                if (!$file || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Choose a PNG or JPEG image.');
                if ((int)($file['size'] ?? 0) < 1 || (int)$file['size'] > 5 * 1024 * 1024) throw new RuntimeException('The image must be between 1 byte and 5 MB.');
                $tmp = (string)($file['tmp_name'] ?? '');
                if ($tmp === '' || !is_uploaded_file($tmp)) throw new RuntimeException('Invalid image upload.');
                $mime = '';
                if (class_exists('finfo')) {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = (string)$finfo->file($tmp);
                } elseif (function_exists('mime_content_type')) {
                    $mime = (string)mime_content_type($tmp);
                }
                $info = @getimagesize($tmp);
                $formats = ['image/png'=>['png',IMAGETYPE_PNG], 'image/jpeg'=>['jpg',IMAGETYPE_JPEG]];
                if (!isset($formats[$mime]) || !is_array($info) || (int)($info[2] ?? 0) !== $formats[$mime][1] || (int)$info[0] > 8000 || (int)$info[1] > 8000) throw new RuntimeException('Only a valid PNG or JPEG up to 8000×8000 is allowed.');
                if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('Payment image directory is unavailable.');
                $filename = 'payment_' . bin2hex(random_bytes(16)) . '.' . $formats[$mime][0];
                $destination = $directory . '/' . $filename;
                if (!move_uploaded_file($tmp, $destination)) throw new RuntimeException('Unable to save the payment image.');
                @chmod($destination, 0644);
                try {
                    $conn->begin_transaction();
                    $activeResult = $conn->query("SELECT COUNT(*) FROM `{$table}` WHERE status=1");
                    $activeRow = $activeResult ? $activeResult->fetch_row() : [0];
                    $status = (int)($activeRow[0] ?? 0) === 0 ? 1 : 0;
                    $stmt = $conn->prepare("INSERT INTO `{$table}` (filename,status) VALUES (?,?)");
                    if (!$stmt) throw new RuntimeException('Unable to prepare the payment image record.');
                    $stmt->bind_param('si', $filename, $status);
                    if (!$stmt->execute()) throw new RuntimeException('Unable to save the payment image record.');
                    $id = (int)$stmt->insert_id;
                    $stmt->close();
                    $conn->commit();
                } catch (Throwable $error) {
                    try { $conn->rollback(); } catch (Throwable $ignored) {}
                    @unlink($destination);
                    throw $error;
                }
                admin_audit('payment_image.uploaded', 'payment_image', (string)$id, ['table'=>$table,'active'=>$status]);
                admin_flash('success', 'Payment image uploaded' . ($status ? ' and activated.' : '.'));
            } elseif ($action === 'activate') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id < 1) throw new RuntimeException('Select a valid payment image.');
                $conn->begin_transaction();
                $conn->query("UPDATE `{$table}` SET status=0 WHERE status<>0");
                $stmt = $conn->prepare("UPDATE `{$table}` SET status=1 WHERE id=?");
                if (!$stmt) throw new RuntimeException('Unable to activate the payment image.');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                if ($stmt->affected_rows !== 1) throw new RuntimeException('Payment image was not found or is already active.');
                $stmt->close();
                $conn->commit();
                admin_audit('payment_image.activated', 'payment_image', (string)$id, ['table'=>$table]);
                admin_flash('success', 'Active payment image updated.');
            } elseif ($action === 'delete') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id < 1) throw new RuntimeException('Select a valid payment image.');
                $stmt = $conn->prepare("SELECT filename,status FROM `{$table}` WHERE id=? LIMIT 1");
                if (!$stmt) throw new RuntimeException('Unable to load the payment image.');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->bind_result($filename, $status);
                $found = $stmt->fetch();
                $stmt->close();
                if (!$found) throw new RuntimeException('Payment image was not found.');
                if ((int)$status === 1) throw new RuntimeException('Activate another image before deleting the active one.');
                $stmt = $conn->prepare("DELETE FROM `{$table}` WHERE id=? AND status=0");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $deleted = $stmt->affected_rows === 1;
                $stmt->close();
                if (!$deleted) throw new RuntimeException('Payment image could not be deleted.');
                $safeName = basename((string)$filename);
                $filePath = $directory . '/' . $safeName;
                if ($safeName !== '' && is_file($filePath)) @unlink($filePath);
                admin_audit('payment_image.deleted', 'payment_image', (string)$id, ['table'=>$table]);
                admin_flash('success', 'Inactive payment image deleted.');
            }
        } catch (Throwable $error) {
            try { $conn->rollback(); } catch (Throwable $ignored) {}
            admin_flash('error', $error->getMessage());
        }
        header('Location: ' . $page);
        exit;
    }

    $rows = [];
    if ($tableReady) {
        try {
            $result = $conn->query("SELECT id,filename,status FROM `{$table}` ORDER BY status DESC,id DESC");
            while ($result && ($row = $result->fetch_assoc())) $rows[] = $row;
        } catch (Throwable $error) {
            admin_flash('error', 'Payment images could not be loaded.');
        }
    }
    $activeCount = count(array_filter($rows, static fn($row)=>(int)$row['status']===1));
    admin_page_header($title, 'payments');
    ?>
    <div class="hero-strip"><div class="card hero-card"><h2><?= admin_h($title) ?></h2><p><?= admin_h($description) ?></p></div><div class="card live-mini"><h3>Payment readiness</h3><div class="live-stat"><strong><?= $activeCount?'Ready':'Setup required' ?></strong><span><?= count($rows) ?> image(s) configured</span></div></div></div>
    <?php if (!$tableReady): ?><div class="alert error">The original <code><?= admin_h($table) ?></code> table is missing. Import the original database before uploading images.</div><?php endif; ?>
    <div class="grid" style="grid-template-columns:minmax(320px,.65fr) minmax(0,1.35fr);align-items:start">
      <form method="post" enctype="multipart/form-data" class="card form-card"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="action" value="upload"><div class="panel-head"><div><h2>Upload image</h2><p>PNG or JPEG · maximum 5 MB.</p></div></div><div class="field"><label>Payment QR / image</label><input type="file" name="image" accept="image/png,image/jpeg" required></div><button class="btn" type="submit" <?= $tableReady?'':'disabled' ?>><?= admin_svg_icon('plus') ?> Upload securely</button></form>
      <div class="card panel"><div class="panel-head"><div><h2>Configured images</h2><p>Only one image can be active at a time.</p></div></div><div class="payment-image-grid">
      <?php if (!$rows): ?><div class="empty">No payment images configured.</div><?php endif; ?>
      <?php foreach ($rows as $row): $id=(int)$row['id']; $active=(int)$row['status']===1; $safe=basename((string)$row['filename']); ?><article class="payment-image-card"><a href="../<?= admin_h($folder) ?>/<?= rawurlencode($safe) ?>" target="_blank" rel="noopener"><img src="../<?= admin_h($folder) ?>/<?= rawurlencode($safe) ?>" alt="Payment image <?= $id ?>"></a><div><strong>#<?= $id ?> · <?= admin_h($safe) ?></strong><span class="pill <?= $active?'enabled':'disabled' ?>"><?= $active?'Active':'Inactive' ?></span></div><?php if (!$active): ?><form method="post" class="actions"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn good" name="action" value="activate">Activate</button><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this inactive image?')">Delete</button></form><?php endif; ?></article><?php endforeach; ?>
      </div></div>
    </div>
    <style>.payment-image-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:13px}.payment-image-card{padding:12px;border:1px solid var(--admin-border);border-radius:16px;background:rgba(8,15,30,.48)}.payment-image-card>a{display:grid;place-items:center;height:170px;overflow:hidden;border-radius:12px;background:#fff}.payment-image-card img{width:100%;height:100%;object-fit:contain}.payment-image-card>div{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:11px 0}.payment-image-card strong{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px}@media(max-width:850px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
    <?php
    admin_page_footer();
}
