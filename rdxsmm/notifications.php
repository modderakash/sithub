<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'create');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'delete' && $id > 0) {
            $conn->begin_transaction();
            $stmt = $conn->prepare('DELETE FROM app_notification_reads WHERE notification_id=?');
            $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
            $stmt = $conn->prepare('DELETE FROM app_notifications WHERE id=?');
            $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
            $conn->commit();
            admin_audit('notification_deleted', 'notification', (string)$id);
            admin_flash('success', 'Notification deleted.');
        } elseif ($action === 'toggle' && $id > 0) {
            $stmt = $conn->prepare('UPDATE app_notifications SET enabled=IF(enabled=1,0,1),updated_at=NOW() WHERE id=?');
            $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
            admin_audit('notification_toggled', 'notification', (string)$id);
            admin_flash('success', 'Notification status updated.');
        } else {
            $target = trim((string)($_POST['user_id'] ?? ''));
            $userId = $target === '' ? null : (int)$target;
            $title = trim((string)($_POST['title'] ?? ''));
            $message = trim((string)($_POST['message'] ?? ''));
            $type = preg_replace('/[^a-z0-9_-]/i', '', (string)($_POST['type'] ?? 'general')) ?: 'general';
            if ($title === '' || $message === '') throw new RuntimeException('Title and message are required.');
            if ($userId !== null) {
                if ($userId < 1) throw new RuntimeException('User ID is invalid.');
                $stmt = $conn->prepare('SELECT id FROM shonu_subjects WHERE id=? LIMIT 1');
                $stmt->bind_param('i', $userId); $stmt->execute(); $stmt->store_result();
                $exists = $stmt->num_rows === 1; $stmt->close();
                if (!$exists) throw new RuntimeException('Target user was not found.');
            }
            $stmt = $conn->prepare('INSERT INTO app_notifications(user_id,title,message,type,enabled,created_at,updated_at) VALUES (?,?,?,?,1,NOW(),NOW())');
            $stmt->bind_param('isss', $userId, $title, $message, $type);
            $stmt->execute(); $newId = (int)$conn->insert_id; $stmt->close();
            admin_audit('notification_created', 'notification', (string)$newId, ['target'=>$userId ?: 'all','type'=>$type]);
            admin_flash('success', $userId ? 'Notification sent to user #'.$userId.'.' : 'Global notification published.');
        }
    } catch (Throwable $e) {
        if ($conn->errno) { try { $conn->rollback(); } catch (Throwable $ignored) {} }
        admin_flash('error', $e->getMessage());
    }
    header('Location: notifications.php'); exit;
}

$rows=[];
$result=$conn->query('SELECT n.*,s.mobile,(SELECT COUNT(*) FROM app_notification_reads r WHERE r.notification_id=n.id AND r.state=1) read_count FROM app_notifications n LEFT JOIN shonu_subjects s ON s.id=n.user_id ORDER BY n.id DESC LIMIT 200');
while($result&&($row=$result->fetch_assoc()))$rows[]=$row;
admin_page_header('Notification Manager','notifications');
?>
<div class="hero-strip"><div class="card hero-card"><h2>Send real in-app notifications</h2><p>Publish to every user or target one user ID. Read state is stored per user.</p></div><div class="card live-mini"><h3>Recent records</h3><div class="live-stat"><strong><?=count($rows)?></strong><span>Loaded notifications</span></div></div></div>
<div class="grid" style="grid-template-columns:minmax(320px,.75fr) minmax(0,1.45fr);align-items:start">
<form method="post" class="card form-card"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><div class="panel-head"><div><h2>Create notification</h2><p>Leave User ID empty for all users.</p></div></div><div class="field"><label>User ID (optional)</label><input type="number" min="1" name="user_id" placeholder="All users"></div><div class="field" style="margin-top:12px"><label>Type</label><select name="type"><option value="general">General</option><option value="deposit">Deposit</option><option value="withdrawal">Withdrawal</option><option value="bonus">Bonus</option><option value="security">Security</option><option value="support">Support</option></select></div><div class="field" style="margin-top:12px"><label>Title</label><input name="title" maxlength="190" required></div><div class="field" style="margin-top:12px"><label>Message</label><textarea name="message" rows="7" required></textarea></div><button class="btn" type="submit" style="margin-top:14px">Publish notification</button></form>
<div class="card panel"><div class="panel-head"><div><h2>Notification history</h2><p>Disabled items no longer appear in the user API.</p></div></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Target</th><th>Content</th><th>Read</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="6" class="empty">No notifications found.</td></tr><?php endif;?><?php foreach($rows as $row):?><tr><td>#<?=(int)$row['id']?><br><small><?=admin_h($row['created_at'])?></small></td><td><?= $row['user_id'] ? 'ID '.(int)$row['user_id'].'<br><small>'.admin_h($row['mobile']?:'').'</small>' : '<span class="pill enabled">All users</span>' ?></td><td><strong><?=admin_h($row['title'])?></strong><br><small><?=admin_h(admin_excerpt($row['message']))?></small><br><span class="pill"><?=admin_h($row['type'])?></span></td><td><?=(int)$row['read_count']?></td><td><span class="pill <?=$row['enabled']?'enabled':'disabled'?>"><?=$row['enabled']?'Enabled':'Paused'?></span></td><td><form method="post" class="actions"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="btn secondary" name="action" value="toggle">Toggle</button><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this notification?')">Delete</button></form></td></tr><?php endforeach;?></tbody></table></div></div>
</div><style>@media(max-width:900px){.pro-content>.grid{grid-template-columns:1fr!important}}</style>
<?php admin_page_footer(); ?>
