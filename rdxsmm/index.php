<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    $forwarded = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? ''));
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') || $forwarded === 'https';
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
require_once __DIR__ . '/conn.php';
require_once dirname(__DIR__) . '/scripthub/app_core.php';
require_once __DIR__ . '/core/icons.php';
app_install_schema($conn);
app_security_headers();
if (!empty($_SESSION['unohs'])) {
    header('Location: ' . admin_permission_landing());
    exit;
}
if (empty($_SESSION['admin_login_csrf'])) {
    $_SESSION['admin_login_csrf'] = bin2hex(random_bytes(32));
}
$error = isset($_GET['err']);
$expired = isset($_GET['expired']);
$loggedOut = isset($_GET['logout']);
$locked = isset($_GET['locked']);
$disabled = isset($_GET['disabled']);
$noPermission = isset($_GET['nopermission']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="color-scheme" content="dark">
<title>BDG Admin · Secure Sign In</title>
<style>
:root{--bg:#050813;--glass:rgba(12,19,36,.74);--line:rgba(148,163,184,.16);--text:#f8fafc;--muted:#8e9cb2;--violet:#8b5cf6;--cyan:#22d3ee;--green:#34d399;--red:#fb7185;--gold:#f6c75c}*{box-sizing:border-box}html,body{min-height:100%}body{margin:0;display:grid;place-items:center;padding:28px;overflow-x:hidden;background:radial-gradient(circle at 12% 8%,rgba(76,29,149,.42),transparent 30%),radial-gradient(circle at 88% 0,rgba(8,145,178,.3),transparent 28%),linear-gradient(145deg,#050813,#090e1d 54%,#040711);color:var(--text);font:14px Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}body:before{content:"";position:fixed;inset:0;pointer-events:none;opacity:.25;background-image:linear-gradient(rgba(255,255,255,.03) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.03) 1px,transparent 1px);background-size:44px 44px;mask-image:linear-gradient(to bottom,#000,transparent 75%)}.orb{position:fixed;border-radius:50%;filter:blur(75px);pointer-events:none;opacity:.25;animation:float 9s ease-in-out infinite alternate}.orb.one{width:300px;height:300px;background:#7c3aed;left:-140px;bottom:-110px}.orb.two{width:230px;height:230px;background:#06b6d4;right:-100px;bottom:4%;animation-delay:-3s}.admin-svg-icon{display:block;width:20px;height:20px;flex:0 0 auto}.shell{position:relative;width:min(100%,1030px);min-height:610px;display:grid;grid-template-columns:1.08fr .92fr;overflow:hidden;border:1px solid var(--line);border-radius:28px;background:rgba(8,13,28,.67);box-shadow:0 42px 110px rgba(0,0,0,.48),inset 0 1px 0 rgba(255,255,255,.035);backdrop-filter:blur(25px) saturate(140%);animation:enter .65s cubic-bezier(.2,.8,.2,1) both}.shell:after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(125deg,rgba(255,255,255,.045),transparent 20%,transparent 70%,rgba(139,92,246,.045))}.visual,.login{position:relative;z-index:1}.visual{padding:48px;overflow:hidden;border-right:1px solid var(--line);background:linear-gradient(145deg,rgba(76,29,149,.25),rgba(15,23,42,.22) 50%,rgba(8,145,178,.1))}.visual:before{content:"";position:absolute;width:390px;height:390px;right:-170px;top:-190px;border:1px solid rgba(103,232,249,.12);border-radius:50%;box-shadow:0 0 0 55px rgba(34,211,238,.025),0 0 0 110px rgba(139,92,246,.018)}.brand{display:flex;align-items:center;gap:12px}.mark{display:grid;place-items:center;width:44px;height:44px;border-radius:15px;background:linear-gradient(145deg,#7c3aed,#22d3ee);box-shadow:0 13px 32px rgba(76,29,149,.42),inset 0 1px 0 rgba(255,255,255,.35)}.mark svg{width:24px;height:24px}.brand strong{display:block;font-size:15px;letter-spacing:.01em}.brand small{display:block;margin-top:3px;color:#8290a6;font-size:9px;font-weight:750;letter-spacing:.13em;text-transform:uppercase}.hero{margin-top:92px}.kicker{display:flex;align-items:center;gap:8px;color:#67e8f9;font-size:9px;font-weight:850;letter-spacing:.17em}.kicker i{width:7px;height:7px;border-radius:50%;background:var(--green);box-shadow:0 0 14px var(--green);animation:pulse 2s ease infinite}.hero h1{max-width:500px;margin:11px 0 17px;font-size:42px;line-height:1.06;letter-spacing:-.045em}.hero h1 span{background:linear-gradient(90deg,#c4b5fd,#67e8f9);-webkit-background-clip:text;background-clip:text;color:transparent}.hero>p{max-width:475px;margin:0;color:#95a3b8;line-height:1.75;font-size:13px}.features{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:30px}.feature{display:flex;align-items:center;gap:10px;padding:12px;border:1px solid rgba(148,163,184,.13);border-radius:14px;background:rgba(8,14,29,.36);color:#b7c2d2;font-size:11px}.feature svg{width:17px;height:17px;color:#67e8f9}.security-note{position:absolute;left:48px;bottom:35px;display:flex;align-items:center;gap:7px;color:#66758d;font-size:10px}.security-note svg{width:14px;height:14px;color:#34d399}.login{display:flex;flex-direction:column;justify-content:center;padding:54px}.login-badge{display:inline-flex;align-items:center;align-self:flex-start;gap:7px;padding:7px 10px;border:1px solid rgba(52,211,153,.16);border-radius:999px;background:rgba(5,150,105,.09);color:#6ee7b7;font-size:9px;font-weight:750;letter-spacing:.08em;text-transform:uppercase}.login-badge svg{width:13px;height:13px}.login h2{margin:18px 0 6px;font-size:28px;letter-spacing:-.025em}.login>p{margin:0 0 27px;color:var(--muted);font-size:12px}.field{margin-bottom:16px}.field label{display:block;margin-bottom:8px;color:#a7b3c5;font-size:11px;font-weight:700}.input-wrap{position:relative}.input-wrap>svg{position:absolute;z-index:2;left:14px;top:50%;width:18px;height:18px;transform:translateY(-50%);color:#68778f}.field input{width:100%;height:49px;padding:0 44px;border:1px solid rgba(148,163,184,.2);border-radius:13px;outline:0;background:rgba(4,9,21,.58);color:#f1f5f9;font-size:13px;box-shadow:inset 0 1px 0 rgba(255,255,255,.02);transition:.2s ease}.field input::placeholder{color:#56657d}.field input:focus{border-color:rgba(34,211,238,.48);box-shadow:0 0 0 4px rgba(34,211,238,.075);background:rgba(4,9,21,.8)}.password-toggle{position:absolute;z-index:3;right:8px;top:50%;width:34px;height:34px;transform:translateY(-50%);display:grid;place-items:center;border:0;border-radius:10px;background:transparent;color:#708098;cursor:pointer}.password-toggle:hover{background:rgba(148,163,184,.08);color:#cbd5e1}.password-toggle svg{width:17px;height:17px}.submit{position:relative;width:100%;height:50px;margin-top:7px;display:flex;align-items:center;justify-content:center;gap:9px;overflow:hidden;border:1px solid rgba(167,139,250,.35);border-radius:13px;background:linear-gradient(135deg,#7c3aed,#2563eb 62%,#0891b2);box-shadow:0 16px 36px rgba(76,29,149,.33);color:#fff;font-weight:850;letter-spacing:.015em;cursor:pointer;transition:.2s ease}.submit:before{content:"";position:absolute;top:0;left:-100%;width:55%;height:100%;transform:skewX(-22deg);background:linear-gradient(90deg,transparent,rgba(255,255,255,.18),transparent);transition:.55s ease}.submit:hover{transform:translateY(-2px);box-shadow:0 21px 43px rgba(76,29,149,.42)}.submit:hover:before{left:145%}.submit svg{width:18px;height:18px}.alert{display:flex;align-items:flex-start;gap:9px;margin-bottom:17px;padding:12px 13px;border:1px solid rgba(251,113,133,.24);border-radius:13px;background:rgba(159,18,57,.16);color:#fecdd3;font-size:11px;line-height:1.45}.alert svg{width:17px;height:17px;flex:0 0 auto;color:#fb7185}.alert.ok{border-color:rgba(52,211,153,.22);background:rgba(5,150,105,.13);color:#a7f3d0}.alert.ok svg{color:#34d399}.foot{display:flex;align-items:center;justify-content:center;gap:7px;margin-top:22px;color:#607089;font-size:10px}.foot svg{width:13px;height:13px;color:#34d399}@keyframes enter{from{opacity:0;transform:translateY(18px) scale(.985)}to{opacity:1;transform:none}}@keyframes float{to{transform:translate(65px,-40px) scale(1.15)}}@keyframes pulse{50%{opacity:.5;transform:scale(.8)}}@media(max-width:800px){body{padding:14px}.shell{grid-template-columns:1fr;min-height:auto;border-radius:22px}.visual{display:none}.login{min-height:590px;padding:38px 27px}.login h2{font-size:26px}}@media(max-width:420px){.login{padding:31px 21px}.field input{height:48px}}@media(prefers-reduced-motion:reduce){*,*:before,*:after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>
</head>
<body>
<span class="orb one"></span><span class="orb two"></span>
<main class="shell">
  <section class="visual">
    <div class="brand"><span class="mark"><?= admin_svg_icon('brand') ?></span><span><strong>BDG Admin</strong><small>Premium Control Center</small></span></div>
    <div class="hero">
      <span class="kicker"><i></i> UNIFIED OPERATIONS</span>
      <h1>Run the complete platform with <span>clarity and control.</span></h1>
      <p>One professional workspace for users, games, deposits, withdrawals, security, live support and system health.</p>
      <div class="features">
        <div class="feature"><?= admin_svg_icon('chart') ?> Live finance intelligence</div>
        <div class="feature"><?= admin_svg_icon('game') ?> Complete game controls</div>
        <div class="feature"><?= admin_svg_icon('finance') ?> Approval workflows</div>
        <div class="feature"><?= admin_svg_icon('chat') ?> First-party live chat</div>
      </div>
    </div>
    <div class="security-note"><?= admin_svg_icon('health') ?> Encrypted session · Audited actions</div>
  </section>
  <section class="login">
    <span class="login-badge"><?= admin_svg_icon('health') ?> Secure administrator access</span>
    <h2>Welcome back</h2>
    <p>Sign in to continue to the BDG control center.</p>
    <?php if ($locked): ?><div class="alert"><?= admin_svg_icon('clock') ?><span>Too many attempts. Please wait 15 minutes and try again.</span></div><?php elseif ($error): ?><div class="alert"><?= admin_svg_icon('ban') ?><span>Username or password is incorrect.</span></div><?php elseif ($expired): ?><div class="alert"><?= admin_svg_icon('clock') ?><span>Your admin session expired. Please sign in again.</span></div><?php elseif ($disabled): ?><div class="alert"><?= admin_svg_icon('ban') ?><span>This administrator account is disabled. Contact the primary administrator.</span></div><?php elseif ($noPermission): ?><div class="alert"><?= admin_svg_icon('ban') ?><span>This account has no assigned modules. Ask the primary administrator to grant access.</span></div><?php elseif ($loggedOut): ?><div class="alert ok"><?= admin_svg_icon('check') ?><span>You have been signed out safely.</span></div><?php endif; ?>
    <form method="post" action="maulyikarisalu.php" autocomplete="on">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['admin_login_csrf'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <div class="field"><label for="adminUsername">Administrator username</label><div class="input-wrap"><?= admin_svg_icon('user') ?><input id="adminUsername" name="username" autocomplete="username" maxlength="100" required autofocus placeholder="Enter admin username"></div></div>
      <div class="field"><label for="adminPassword">Password</label><div class="input-wrap"><?= admin_svg_icon('settings') ?><input id="adminPassword" type="password" name="password" autocomplete="current-password" maxlength="200" required placeholder="Enter password"><button class="password-toggle" id="togglePassword" type="button" aria-label="Show password"><?= admin_svg_icon('eye') ?></button></div></div>
      <button class="submit" type="submit"><?= admin_svg_icon('external') ?> Sign in securely</button>
    </form>
    <div class="foot"><?= admin_svg_icon('health') ?> Protected area · Every sensitive action is audited</div>
  </section>
</main>
<script>
(function(){var button=document.getElementById('togglePassword'),input=document.getElementById('adminPassword');if(!button||!input)return;button.addEventListener('click',function(){var show=input.type==='password';input.type=show?'text':'password';button.setAttribute('aria-label',show?'Hide password':'Show password');input.focus()})})();
</script>
</body>
</html>
