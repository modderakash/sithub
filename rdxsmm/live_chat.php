<?php
require_once __DIR__ . '/core/layout.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $sid = max(0, (int)($_POST['session_id'] ?? 0));
    $action = (string)($_POST['action'] ?? 'send');
    if ($sid > 0) {
        $result = $conn->query('SELECT id,status,user_id FROM app_chat_sessions WHERE id=' . $sid . ' LIMIT 1');
        $session = $result ? $result->fetch_assoc() : null;
        if ($session) {
            try {
                if ($action === 'close') {
                    if (!app_setting_bool('chat_admin_close_enabled', true)) throw new RuntimeException('Admin chat close is disabled.');
                    $by = 'admin:' . admin_name();
                    $stmt = $conn->prepare("UPDATE app_chat_sessions SET status='closed',closed_by=?,closed_at=NOW(),last_message_at=NOW() WHERE id=? AND status='open'");
                    $stmt->bind_param('si', $by, $sid);
                    $stmt->execute();
                    $stmt->close();
                    admin_audit('chat.closed', 'chat_session', (string)$sid);
                } elseif ($action === 'send') {
                    if ($session['status'] !== 'open') throw new RuntimeException('This chat session is closed.');
                    $text = trim((string)($_POST['message'] ?? ''));
                    $maxLength = max(100, min(5000, (int)app_setting('chat_max_message_length', '2000')));
                    if ((function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text)) > $maxLength) throw new RuntimeException('Reply is too long.');
                    $path = isset($_FILES['image']) ? admin_upload_png($_FILES['image']) : null;
                    if ($text === '' && !$path) throw new RuntimeException('Enter a message or upload a PNG.');
                    $context = preg_replace('/[^a-z_]/', '', (string)($_POST['context_type'] ?? ''));
                    $contextRaw = trim((string)($_POST['context_id'] ?? ''));
                    $contextId = function_exists('mb_substr') ? mb_substr($contextRaw, 0, 100, 'UTF-8') : substr($contextRaw, 0, 100);
                    $sender='admin'; $senderId=admin_name(); $type=$path?'image':'text';
                    $stmt=$conn->prepare('INSERT INTO app_chat_messages(session_id,sender_type,sender_id,message_type,message_text,attachment_path,context_type,context_id,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())');
                    $stmt->bind_param('isssssss',$sid,$sender,$senderId,$type,$text,$path,$context,$contextId);
                    $stmt->execute();
                    $stmt->close();
                    $conn->query('UPDATE app_chat_sessions SET last_message_at=NOW() WHERE id=' . $sid);
                    admin_audit('chat.message.sent', 'chat_session', (string)$sid, ['context'=>$context,'context_id'=>$contextId]);
                }
                admin_flash('success', 'Chat action completed.');
            } catch (Throwable $e) {
                admin_flash('error', $e->getMessage());
            }
        }
    }
    header('Location: live_chat.php?session=' . $sid);
    exit;
}

$sessions=[]; $selectedId=0; $selected=null; $messages=[];
$hasUsers = app_table_exists('shonu_subjects');
$hasWallet = app_table_exists('shonu_kaichila');
$mobileSelect = $hasUsers ? ',u.mobile' : ",'' AS mobile";
$walletSelect = $hasWallet ? ',COALESCE((SELECT k.motta FROM shonu_kaichila k WHERE k.balakedara=c.user_id LIMIT 1),0) AS wallet_balance' : ',0 AS wallet_balance';
$userJoin = $hasUsers ? ' LEFT JOIN shonu_subjects u ON u.id=c.user_id ' : ' ';
try {
    if (app_table_exists('app_chat_sessions')) {
        $sql='SELECT c.*'.$mobileSelect.$walletSelect.' FROM app_chat_sessions c'.$userJoin." ORDER BY (c.status='open') DESC,c.last_message_at DESC LIMIT 150";
        $result=$conn->query($sql);
        while ($result && ($row=$result->fetch_assoc())) $sessions[]=$row;
    }
    $selectedId=max(0,(int)($_GET['session']??($sessions[0]['id']??0)));
    if ($selectedId > 0) {
        $sql='SELECT c.*'.$mobileSelect.$walletSelect.' FROM app_chat_sessions c'.$userJoin.' WHERE c.id='.$selectedId.' LIMIT 1';
        $result=$conn->query($sql);
        $selected=$result?$result->fetch_assoc():null;
        if ($selected && app_table_exists('app_chat_messages')) {
            $result=$conn->query('SELECT * FROM app_chat_messages WHERE session_id='.$selectedId.' ORDER BY id ASC LIMIT 300');
            while ($result && ($row=$result->fetch_assoc())) $messages[]=$row;
        }
    }
} catch (Throwable $e) {
    error_log('[admin live_chat] ' . $e->getMessage());
}
$pollSeconds=max(2,min(15,(int)app_setting('chat_poll_seconds','3')));
admin_page_header('Live Chat Console','chat');
?>
<div class="panel-head"><div><h2>Live support sessions</h2><p>User messages and session status update automatically. Replies, PNG uploads and order/deposit/withdraw/bonus context stay in this one console.</p></div><span class="pill enabled"><i class="fa-solid fa-circle"></i> Live · every <?=$pollSeconds?>s</span></div>
<div class="chat-layout" id="chatApp" data-session="<?=$selectedId?>" data-poll="<?=$pollSeconds?>">
  <aside class="card chat-list" id="chatList">
    <?php if(!$sessions): ?><div class="empty">No chat sessions yet.</div><?php else: foreach($sessions as $item): ?>
      <a class="chat-session <?= (int)$item['id']===$selectedId?'active':'' ?>" href="?session=<?= (int)$item['id'] ?>"><strong><span><?= admin_h($item['mobile']?:'User') ?></span><span class="pill <?= admin_h($item['status']) ?>"><?= admin_h($item['status']) ?></span></strong><p>UID <?= (int)$item['user_id'] ?> · Session #<?= (int)$item['id'] ?> · ₹<?= number_format((float)($item['wallet_balance']??0),2) ?></p></a>
    <?php endforeach; endif; ?>
  </aside>
  <section class="card panel" id="chatPanel">
    <div id="noSelection" class="empty" <?=$selected?'hidden':''?>>Select a chat session.</div>
    <div id="selectedChat" <?=$selected?'':'hidden'?>>
      <div class="panel-head"><div><h2 id="chatUserName"><?=admin_h($selected['mobile']??'User')?></h2><p id="chatUserMeta"><?php if($selected):?>User ID: <?=(int)$selected['user_id']?> · Session #<?=(int)$selected['id']?> · Wallet ₹<?=number_format((float)($selected['wallet_balance']??0),2)?> · <?=admin_h($selected['status'])?><?php endif;?></p></div><form id="closeForm" method="post" onsubmit="return confirm('Close this chat session?')" <?=$selected&&$selected['status']==='open'?'':'hidden'?>><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="session_id" value="<?=$selectedId?>"><button class="btn danger" name="action" value="close">Close session</button></form></div>
      <div class="messages" id="messages">
        <?php if(!$messages): ?><div class="empty">No messages yet.</div><?php else: foreach($messages as $message): ?><div class="message <?=$message['sender_type']==='admin'?'admin':''?>"><?php if($message['message_text']):?><div><?=nl2br(admin_h($message['message_text']))?></div><?php endif;?><?php if($message['attachment_path']):?><a target="_blank" href="..<?=admin_h($message['attachment_path'])?>"><img src="..<?=admin_h($message['attachment_path'])?>" alt="PNG attachment"></a><?php endif;?><?php if($message['context_type']):?><small><i class="fa-solid fa-link"></i> <?=admin_h($message['context_type'])?>: <?=admin_h($message['context_id'])?></small><?php endif;?><small><?=admin_h($message['sender_type'])?> · <?=admin_h($message['created_at'])?></small></div><?php endforeach; endif;?>
      </div>
      <form id="replyForm" method="post" enctype="multipart/form-data" class="form-card" style="padding:16px 0 0" <?=$selected&&$selected['status']==='open'?'':'hidden'?>><input type="hidden" name="csrf" value="<?=admin_h(admin_csrf_token())?>"><input type="hidden" name="session_id" value="<?=$selectedId?>"><div class="field"><label>Reply</label><textarea name="message" maxlength="<?=max(100,min(5000,(int)app_setting('chat_max_message_length','2000')))?>" placeholder="Type your support reply…"></textarea></div><div class="form-grid"><div class="field"><label>PNG attachment</label><input type="file" name="image" accept="image/png"></div><div class="field"><label>Context</label><select name="context_type"><option value="">No context</option><option value="order">Order</option><option value="deposit">Deposit</option><option value="withdraw">Withdraw</option><option value="bonus">Bonus</option></select></div><div class="field"><label>Context ID</label><input name="context_id" maxlength="100" placeholder="Order / request ID"></div></div><div class="actions" style="justify-content:flex-end;margin-top:14px"><button class="btn" name="action" value="send"><i class="fa-solid fa-paper-plane"></i> Send reply</button></div></form>
    </div>
  </section>
</div>
<script>
(function(){
  const app=document.getElementById('chatApp'),list=document.getElementById('chatList'),box=document.getElementById('messages');
  const selectedId=Number(app.dataset.session||0),pollMs=Number(app.dataset.poll||3)*1000;
  let messageSignature='';
  function node(tag,className,text){const el=document.createElement(tag);if(className)el.className=className;if(text!==undefined)el.textContent=text;return el}
  function renderSessions(items){list.textContent='';if(!items.length){list.append(node('div','empty','No chat sessions yet.'));return}items.forEach(item=>{const a=node('a','chat-session'+(Number(item.id)===selectedId?' active':''));a.href='?session='+encodeURIComponent(item.id);const strong=node('strong');strong.append(node('span','',item.mobile||'User'));strong.append(node('span','pill '+String(item.status||''),String(item.status||'')));a.append(strong);a.append(node('p','',`UID ${Number(item.user_id)} · Session #${Number(item.id)} · ₹${Number(item.wallet_balance||0).toFixed(2)}`));list.append(a)})}
  function renderMessages(items){const signature=items.map(item=>`${item.id}:${item.message_text||''}:${item.attachment_path||''}`).join('|');if(signature===messageSignature)return;const nearBottom=box.scrollHeight-box.scrollTop-box.clientHeight<120;messageSignature=signature;box.textContent='';if(!items.length){box.append(node('div','empty','No messages yet.'));return}items.forEach(item=>{const wrap=node('div','message'+(item.sender_type==='admin'?' admin':''));if(item.message_text){const text=node('div');text.style.whiteSpace='pre-wrap';text.textContent=item.message_text;wrap.append(text)}if(item.attachment_path&&String(item.attachment_path).startsWith('/uploads/chat/')){const a=node('a');a.target='_blank';a.rel='noopener';a.href='..'+item.attachment_path;const img=node('img');img.src='..'+item.attachment_path;img.alt='PNG attachment';a.append(img);wrap.append(a)}if(item.context_type)wrap.append(node('small','',`${item.context_type}: ${item.context_id||''}`));wrap.append(node('small','',`${item.sender_type} · ${item.created_at||''}`));box.append(wrap)});if(nearBottom)box.scrollTop=box.scrollHeight}
  function renderSelected(item,messages){const no=document.getElementById('noSelection'),selected=document.getElementById('selectedChat');if(!item){no.hidden=false;selected.hidden=true;return}no.hidden=true;selected.hidden=false;document.getElementById('chatUserName').textContent=item.mobile||'User';document.getElementById('chatUserMeta').textContent=`User ID: ${Number(item.user_id)} · Session #${Number(item.id)} · Wallet ₹${Number(item.wallet_balance||0).toFixed(2)} · ${item.status}`;const open=item.status==='open';document.getElementById('closeForm').hidden=!open;document.getElementById('replyForm').hidden=!open;renderMessages(messages||[])}
  async function refresh(){try{const response=await fetch('live_chat_feed.php?session='+selectedId+'&ts='+Date.now(),{cache:'no-store'});if(response.status===401){location.href='index.php?expired=1';return}const data=await response.json();if(!data.ok)return;renderSessions(data.sessions||[]);renderSelected(data.selected,data.messages||[]);if(!selectedId&&(data.sessions||[]).length)location.href='?session='+encodeURIComponent(data.sessions[0].id)}catch(e){}}
  if(box)box.scrollTop=box.scrollHeight;setInterval(()=>{if(!document.hidden)refresh()},pollMs);
})();
</script>
<?php admin_page_footer(); ?>
