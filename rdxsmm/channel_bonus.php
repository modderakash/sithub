<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

$tableReady = app_table_exists('app_channel_bonus_rules');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = (string)($_POST['action'] ?? 'save');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if (!$tableReady) {
            throw new RuntimeException('Channel bonus table is not available. Run the V9 upgrade first.');
        }
        if ($action === 'delete' && $id > 0) {
            $stmt = $conn->prepare('DELETE FROM app_channel_bonus_rules WHERE id=?');
            $stmt->bind_param('i', $id);$stmt->execute();$stmt->close();
            admin_audit('channel_bonus_delete', 'channel_bonus', (string)$id);
            admin_flash('success', 'Channel bonus rule deleted.');
        } elseif ($action === 'toggle' && $id > 0) {
            $stmt = $conn->prepare('UPDATE app_channel_bonus_rules SET enabled=IF(enabled=1,0,1),updated_at=NOW() WHERE id=?');
            $stmt->bind_param('i', $id);$stmt->execute();$stmt->close();
            admin_audit('channel_bonus_toggle', 'channel_bonus', (string)$id);
            admin_flash('success', 'Channel bonus status updated.');
        } else {
            $method = strtolower(trim((string)($_POST['method_code'] ?? '*')));
            $method = $method === '*' ? '*' : preg_replace('/[^a-z0-9_-]/', '', $method);
            $title = trim((string)($_POST['title'] ?? ''));
            $min = round(max(0, (float)($_POST['min_amount'] ?? 0)), 2);
            $max = round(max(0, (float)($_POST['max_amount'] ?? 0)), 2);
            $percent = round(max(0, (float)($_POST['bonus_percent'] ?? 0)), 4);
            $fixed = round(max(0, (float)($_POST['bonus_fixed'] ?? 0)), 2);
            $cap = round(max(0, (float)($_POST['max_bonus'] ?? 0)), 2);
            $sort = (int)($_POST['sort_order'] ?? 0);
            $enabled = isset($_POST['enabled']) ? 1 : 0;
            if ($method === '' || $title === '') throw new RuntimeException('Channel and title are required.');
            if ($max > 0 && $max < $min) throw new RuntimeException('Maximum deposit must be zero or at least the minimum deposit.');
            if ($percent <= 0 && $fixed <= 0) throw new RuntimeException('Set a percentage or fixed bonus greater than zero.');
            if ($percent > 1000) throw new RuntimeException('Bonus percentage is too high.');
            if ($id > 0) {
                $stmt = $conn->prepare('UPDATE app_channel_bonus_rules SET method_code=?,title=?,min_amount=?,max_amount=?,bonus_percent=?,bonus_fixed=?,max_bonus=?,enabled=?,sort_order=?,updated_at=NOW() WHERE id=?');
                $stmt->bind_param('ssdddddiii',$method,$title,$min,$max,$percent,$fixed,$cap,$enabled,$sort,$id);
            } else {
                $stmt = $conn->prepare('INSERT INTO app_channel_bonus_rules(method_code,title,min_amount,max_amount,bonus_percent,bonus_fixed,max_bonus,enabled,sort_order,updated_at) VALUES (?,?,?,?,?,?,?,?,?,NOW())');
                $stmt->bind_param('ssdddddii',$method,$title,$min,$max,$percent,$fixed,$cap,$enabled,$sort);
            }
            $stmt->execute();$savedId=$id>0?$id:(int)$conn->insert_id;$stmt->close();
            admin_audit('channel_bonus_save', 'channel_bonus', (string)$savedId, ['channel'=>$method,'percent'=>$percent,'fixed'=>$fixed]);
            admin_flash('success', 'Channel bonus rule saved. New approvals will use it automatically.');
        }
    } catch (Throwable $e) {
        admin_flash('error', $e->getMessage());
    }
    header('Location: channel_bonus.php');exit;
}

$edit = null;
if ($tableReady && (int)($_GET['edit'] ?? 0) > 0) {
    $id=(int)$_GET['edit'];$stmt=$conn->prepare('SELECT * FROM app_channel_bonus_rules WHERE id=?');$stmt->bind_param('i',$id);$stmt->execute();$result=$stmt->get_result();$edit=$result?$result->fetch_assoc():null;$stmt->close();
}
$rows=[];
if ($tableReady) {$result=$conn->query('SELECT * FROM app_channel_bonus_rules ORDER BY enabled DESC,sort_order ASC,id DESC');while($result&&($row=$result->fetch_assoc()))$rows[]=$row;}
$channels=['*'=>'All channels'];
if (app_table_exists('app_payment_methods')) {$result=$conn->query('SELECT code,name FROM app_payment_methods ORDER BY sort_order,id');while($result&&($row=$result->fetch_assoc()))$channels[(string)$row['code']]=(string)$row['name'];}
if (app_table_exists('thevani')) {$result=$conn->query("SELECT DISTINCT mula FROM thevani WHERE mula IS NOT NULL AND mula<>'' ORDER BY mula LIMIT 100");while($result&&($row=$result->fetch_assoc())){$code=strtolower(preg_replace('/[^a-zA-Z0-9_-]/','',(string)$row['mula']));if($code!=='')$channels[$code]=(string)$row['mula'];}}

admin_page_header('Channel Bonus Manager','channel-bonus');
$v=$edit?:['id'=>0,'method_code'=>'*','title'=>'','min_amount'=>'0','max_amount'=>'0','bonus_percent'=>'0','bonus_fixed'=>'0','max_bonus'=>'0','enabled'=>1,'sort_order'=>0];
?>
<div class="hero-strip"><div class="card hero-card"><h2>Automatic deposit-channel rewards</h2><p>The matching rule is calculated inside the approval transaction. A processed deposit cannot receive the bonus twice.</p></div><div class="card live-mini"><h3>Active rules</h3><div class="live-stat"><strong><?=count(array_filter($rows,static fn($r)=>(int)$r['enabled']===1))?></strong><span><?=count($rows)?> total rules</span></div></div></div>
<div class="grid two">
  <div class="card panel"><div class="panel-head"><div><h2><?=$edit?'Edit':'Add'?> rule</h2><p>Use “All channels” as a fallback. Zero maximum means unlimited.</p></div></div>
    <form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$v['id']?>">
      <label>Channel<select class="input" name="method_code"><?php foreach($channels as $code=>$name):?><option value="<?=admin_h($code)?>" <?=$v['method_code']===$code?'selected':''?>><?=admin_h($name)?> (<?=admin_h($code)?>)</option><?php endforeach;?></select></label>
      <label>Rule title<input class="input" name="title" maxlength="120" required value="<?=admin_h($v['title'])?>" placeholder="UPI welcome bonus"></label>
      <label>Minimum deposit<input class="input" type="number" name="min_amount" min="0" step="0.01" value="<?=admin_h($v['min_amount'])?>"></label>
      <label>Maximum deposit<input class="input" type="number" name="max_amount" min="0" step="0.01" value="<?=admin_h($v['max_amount'])?>"></label>
      <label>Bonus percent<input class="input" type="number" name="bonus_percent" min="0" max="1000" step="0.0001" value="<?=admin_h($v['bonus_percent'])?>"></label>
      <label>Fixed bonus<input class="input" type="number" name="bonus_fixed" min="0" step="0.01" value="<?=admin_h($v['bonus_fixed'])?>"></label>
      <label>Bonus cap<input class="input" type="number" name="max_bonus" min="0" step="0.01" value="<?=admin_h($v['max_bonus'])?>"></label>
      <label>Priority<input class="input" type="number" name="sort_order" value="<?=(int)$v['sort_order']?>"></label>
      <label class="check"><input type="checkbox" name="enabled" value="1" <?=(int)$v['enabled']===1?'checked':''?>> Enabled</label>
      <div class="actions"><button class="btn" name="action" value="save" <?=$tableReady?'':'disabled'?>>Save rule</button><?php if($edit):?><a class="btn secondary" href="channel_bonus.php">Cancel</a><?php endif;?></div>
    </form>
  </div>
  <div class="card panel"><div class="panel-head"><div><h2>How matching works</h2><p>Exact channel → highest matching minimum → priority → oldest rule.</p></div></div><ul><li>Bonus = deposit × percentage + fixed amount.</li><li>Bonus cap limits the calculated reward.</li><li>Only future approved deposits are affected.</li><li>Every applied rule and amount is written to the admin audit log.</li></ul></div>
</div>
<div class="card panel"><div class="panel-head"><div><h2>Configured rules</h2><p>Disable a campaign instantly without deleting its setup.</p></div></div><div class="table-wrap"><table><thead><tr><th>ID / Channel</th><th>Rule</th><th>Deposit range</th><th>Reward</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if(!$tableReady):?><tr><td colspan="6" class="empty">V9 channel bonus table is unavailable.</td></tr><?php elseif(!$rows):?><tr><td colspan="6" class="empty">No channel bonus rules yet.</td></tr><?php endif;?>
<?php foreach($rows as $r):?><tr><td>#<?=(int)$r['id']?><br><strong><?=admin_h($r['method_code']==='*'?'All channels':$r['method_code'])?></strong></td><td><?=admin_h($r['title'])?><br><small>Priority <?=(int)$r['sort_order']?></small></td><td>₹<?=number_format((float)$r['min_amount'],2)?> – <?=$r['max_amount']>0?'₹'.number_format((float)$r['max_amount'],2):'Unlimited'?></td><td><?=number_format((float)$r['bonus_percent'],4)?>% + ₹<?=number_format((float)$r['bonus_fixed'],2)?><br><small>Cap: <?=$r['max_bonus']>0?'₹'.number_format((float)$r['max_bonus'],2):'None'?></small></td><td><span class="pill <?=(int)$r['enabled']===1?'enabled':'warning'?>"><?=(int)$r['enabled']===1?'Enabled':'Disabled'?></span></td><td><div class="actions"><a class="btn secondary" href="?edit=<?=(int)$r['id']?>">Edit</a><form method="post"><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="btn secondary" name="action" value="toggle">Toggle</button><button class="btn danger" name="action" value="delete" onclick="return confirm('Delete this bonus rule?')">Delete</button></form></div></td></tr><?php endforeach;?>
</tbody></table></div></div>
<?php admin_page_footer(); ?>
