<?php
require_once __DIR__ . '/_app_api.php';
app_api_require_post();
$body = app_api_input();
foreach (['language', 'random', 'signature', 'timestamp'] as $field) {
    if (!array_key_exists($field, $body)) {
        app_api_send(null, 7, 'Param is Invalid', 200, 6);
    }
}
app_api_require_signature($body);
$user = app_api_user();

$parts = [];
try {
    $stmt = $conn->prepare('SELECT id FROM tb_agent WHERE userid=? AND status=1 LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('i', $user['id']);
        $stmt->execute();
        $agentId = null;
        $stmt->bind_result($agentId);
        if ($stmt->fetch()) {
            $parts[] = '<a href="/agent_details.php" style="color:#6badde;display:block;text-align:center;font-size:18px;font-weight:700">Open verified agent performance dashboard →</a>';
        }
        $stmt->close();
    }

    if (app_table_exists('app_site_messages')) {
        $result = $conn->query("SELECT title,message FROM app_site_messages WHERE enabled=1 AND (starts_at IS NULL OR starts_at<=NOW()) AND (ends_at IS NULL OR ends_at>=NOW()) ORDER BY sort_order ASC,id DESC LIMIT 5");
        while ($result && ($row = $result->fetch_assoc())) {
            $title = htmlspecialchars((string)$row['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $message = nl2br(htmlspecialchars((string)$row['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            $parts[] = '<section style="margin:10px 0;padding:12px;border:1px solid #334155;border-radius:12px"><strong>' . $title . '</strong><div style="margin-top:5px">' . $message . '</div></section>';
        }
    }
} catch (Throwable $error) {
    error_log('[site message] ' . $error->getMessage());
}

$parts[] = '<div style="width:100%;max-width:300px;margin:12px auto;overflow:hidden;text-align:center"><img src="/apiimages/BDGWin/editor/moregamecommingsone.jpg" alt="BDGWin updates" style="width:100%;height:auto;border-radius:12px"></div>';
app_api_send(implode('', $parts));
