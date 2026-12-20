<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'save');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'delete' && $id > 0) {
            $stmt = $conn->prepare('DELETE FROM app_site_messages WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            admin_audit('site_message_deleted', 'site_message', (string)$id);
            admin_flash('success', 'Site message deleted.');
        } elseif ($action === 'toggle' && $id > 0) {
            $stmt = $conn->prepare('UPDATE app_site_messages SET enabled=IF(enabled=1,0,1),updated_at=NOW() WHERE id=?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            admin_audit('site_message_toggled', 'site_message', (string)$id);
            admin_flash('success', 'Site message status updated.');
        } else {
            $title = trim((string)($_POST['title'] ?? ''));
            $message = trim((string)($_POST['message'] ?? ''));
            $sort = (int)($_POST['sort_order'] ?? 0);
            $enabled = isset($_POST['enabled']) ? 1 : 0;
            $startsAt = trim((string)($_POST['starts_at'] ?? '')) ?: null;
            $endsAt = trim((string)($_POST['ends_at'] ?? '')) ?: null;
            if ($title === '' || $message === '') {
                throw new RuntimeException('Title and message are required.');
            }
            if ($startsAt !== null) $startsAt = date('Y-m-d H:i:s', strtotime($startsAt));
            if ($endsAt !== null) $endsAt = date('Y-m-d H:i:s', strtotime($endsAt));
            if ($startsAt !== null && $endsAt !== null && $endsAt < $startsAt) {
                throw new RuntimeException('End time must be after start time.');
            }
            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE app_site_messages SET title=?,message=?,enabled=?,sort_order=?,starts_at=?,ends_at=?,updated_at=NOW() WHERE id=?');
                $stmt->bind_param('ssiissi', $title, $message, $enabled, $sort, $startsAt, $endsAt, $id);
            } else {
                $stmt = $conn->prepare('INSERT INTO app_site_messages(title,message,enabled,sort_order,starts_at,ends_at,created_at,updated_at) VALUES (?,?,?,?,?,?,NOW(),NOW())');
                $stmt->bind_param('ssiiss', $title, $message, $enabled, $sort, $startsAt, $endsAt);
            }
            $stmt->execute();
            $savedId = $id > 0 ? $id : (int)$conn->insert_id;
            $stmt->close();
            admin_audit('site_message_saved', 'site_message', (string)$savedId);
            admin_flash('success', 'Site message saved and connected to the user API.');
        }
    } catch (Throwable $e) {
        admin_flash('error', $e->getMessage());
    }
    header('Location: site_messages.php');
    exit;
}

$edit = null;
if (($editId = (int)($_GET['edit'] ?? 0)) > 0) {
    $stmt = $conn->prepare('SELECT * FROM app_site_messages WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
$rows = [];
$result = $conn->query('SELECT * FROM app_site_messages ORDER BY sort_order,id DESC');
while ($result && ($row = $result->fetch_assoc())) $rows[] = $row;

admin_page_header('Site Message Manager', 'messages');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Publish real messages to the user application</h2><p>Only enabled messages inside their optional schedule are returned by GetSiteMessageList.</p></div><div class="card live-mini"><h3>Messages</h3><div class="live-stat"><strong><?= count($rows) ?></strong><span>Configured records</span></div></div></div>
<div class="grid" style="grid-template-columns:minmax(330px,.8fr) minmax(0,1.4fr);align-items:start">
<form method="post" class="card form-card" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <div class="panel-head"><div><h2><?= $edit ? 'Edit message' : 'New message' ?></h2><p>No hard-coded JSON is used.</p></div></div>
  <div class="field"><label>Title</label><input name="title" maxlength="190" required value="<?= admin_h($edit['title'] ?? '') ?>"></div>
  <div class="field" style="margin-top:12px"><label>Message</label><textarea name="message" rows="7" required><?= admin_h($edit['message'] ?? '') ?></textarea></div>
  <div class="form-grid" style="margin-top:12px"><div class="field"><label>Sort order</label><input type="number" name="sort_order" value="<?= (int)($edit['sort_order'] ?? 0) ?>"></div><div class="field"><label>Enabled</label><label class="switch"><input type="checkbox" name="enabled" value="1" <?= !isset($edit['enabled']) || $edit['enabled'] ? 'checked' : '' ?>><span class="slider"></span></label></div><div class="field"><label>Starts at (optional)</label><input type="datetime-local" name="starts_at" value="<?= !empty($edit['starts_at']) ? admin_h(date('Y-m-d\TH:i', strtotime($edit['starts_at']))) : '' ?>"></div><div class="field"><label>Ends at (optional)</label><input type="datetime-local" name="ends_at" value="<?= !empty($edit['ends_at']) ? admin_h(date('Y-m-d\TH:i', strtotime($edit['ends_at']))) : '' ?>"></div></div>
  <div class="actions" style="margin-top:15px"><button class="btn" type="submit">Save message</button><?php if($edit):?><a class="btn secondary" href="site_messages.php">Cancel</a><?php endif;?></div>
</form>
<div class="card panel"><div class="panel-head"><div><h2>Published message list</h2><p>Edit, pause or remove any record.</p></div></div><div class="table-wrap"><table><thead><tr><th>Title</th><th>Schedule</th><th>Status</th><th>Sort</th><th>Actions</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="5" class="empty">No messages configured.</td></tr><?php endif;?>
<?php foreach($rows as $row):?><tr><td><strong><?= admin_h($row['title']) ?></strong><br><small><?= admin_h(admin_excerpt($row['message'])) ?></small></td><td><?= admin_h($row['starts_at'] ?: 'Immediately') ?><br><small><?= admin_h($row['ends_at'] ?: 'No expiry') ?></small></td><td><span class="pill <?= $row['enabled']?'enabled':'disabled' ?>"><?= $row['enabled']?'Enabled':'Paused' ?></span></td><td><?= (int)$row['sort_order'] ?></td><td><div class="actions"><a class="btn secondary" href="?edit=<?= (int)$row['id'] ?>">Edit</a><form method="post"><input type="hidden" name="csrf" value="<?= admin_h(admin_csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn secondary" name="action" value="toggle">Toggle</button><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this message?')">Delete</button></form></div></td></tr><?php endforeach;?>
</tbody></table></div></div>
</div>
<style>@media(max-width:900px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
