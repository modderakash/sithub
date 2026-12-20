<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/icons.php';

/**
 * Shared page shell for the newer admin modules.
 * It deliberately uses the same navbar/sidebar markup and compass.php as the
 * legacy admin pages, so every authenticated screen has one UI and one menu.
 */
function admin_page_header(string $title, string $active = 'dashboard'): void
{
    global $conn;
    $flash = admin_take_flash();
    $safeTitle = admin_h($title);
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no,viewport-fit=cover">
<meta name="color-scheme" content="dark">
<title><?= $safeTitle ?> · BDG Admin</title>
<link rel="stylesheet" href="vendors/mdi/css/materialdesignicons.min.css">
<link rel="stylesheet" href="vendors/feather/feather.css">
<link rel="stylesheet" href="vendors/base/vendor.bundle.base.css">
<link rel="stylesheet" href="vendors/flag-icon-css/css/flag-icon.min.css">
<link rel="stylesheet" href="vendors/font-awesome/css/font-awesome.min.css">
<link rel="stylesheet" href="vendors/jquery-bar-rating/fontawesome-stars-o.css">
<link rel="stylesheet" href="vendors/jquery-bar-rating/fontawesome-stars.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="assets/pro-admin.css">
<link rel="stylesheet" href="assets/pro-legacy.css">
<link rel="stylesheet" href="assets/admin-unified.css?v=20260722-11">
<link rel="shortcut icon" href="images/favicon.png">
</head>
<body>
<div class="container-scroller">
  <nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
    <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center">
      <a class="navbar-brand bdg-admin-brand" href="<?= admin_h(admin_permission_landing()) ?>" aria-label="BDG Admin home">
        <span class="bdg-brand-mark" aria-hidden="true"><?= admin_svg_icon('brand', 'admin-svg-icon brand-svg') ?></span>
        <span class="brand-copy"><strong>BDG Admin</strong><small>Control Center</small></span>
      </a>
    </div>
    <div class="navbar-menu-wrapper d-flex align-items-center justify-content-between">
      <div class="admin-header-left">
        <button class="navbar-toggler align-self-center" type="button" data-toggle="minimize" aria-label="Toggle sidebar"><?= admin_svg_icon('menu') ?></button>
        <label class="admin-menu-search" for="adminMenuSearch"><?= admin_svg_icon('search') ?><input id="adminMenuSearch" type="search" autocomplete="off" placeholder="Search control center (Ctrl + /)" aria-label="Search admin menu"></label>
      </div>
      <div class="admin-header-actions">
        <span class="admin-language" title="Dashboard language"><?= admin_svg_icon('globe') ?> EN</span>
        <?php if(admin_permission_can('support')): ?><a href="../support-center.php?source=admin" title="Support Center"><?= admin_svg_icon('user') ?></a>
        <a href="live_chat.php" title="Live Chat"><?= admin_svg_icon('chat') ?><span class="action-status-dot"></span></a><?php endif; ?>
        <?php if(admin_permission_can('managegame')): ?><a href="system_health.php" title="System Health"><?= admin_svg_icon('health') ?></a>
        <a href="adminpass.php" title="Admin Settings"><?= admin_svg_icon('settings') ?></a><?php endif; ?>
        <span class="admin-avatar" title="<?= admin_h(admin_name()) ?>"><?= admin_h(strtoupper(substr(admin_name(), 0, 1))) ?></span>
        <a href="logout.php" title="Logout"><?= admin_svg_icon('logout') ?></a>
      </div>
      <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas" aria-label="Open navigation"><?= admin_svg_icon('menu') ?></button>
    </div>
  </nav>

  <div class="container-fluid page-body-wrapper">
    <nav class="sidebar sidebar-offcanvas" id="sidebar">
      <?php include dirname(__DIR__) . '/compass.php'; ?>
    </nav>

    <div class="main-panel">
      <div class="content-wrapper admin-unified-page admin-page-<?= admin_h($active) ?>">
        <div class="admin-page-titlebar">
          <div class="title-copy"><small>BDG ADMIN / <?= admin_h(strtoupper($active)) ?></small><h1><?= $safeTitle ?></h1></div>
          <div class="admin-page-actions">
            <a href="<?= admin_h(admin_permission_landing()) ?>" title="Allowed home"><?= admin_svg_icon('dashboard') ?></a>
            <a href="../" title="Open Website"><?= admin_svg_icon('external') ?></a>
          </div>
        </div>
        <?php if ($flash): ?><div class="alert <?= admin_h($flash['type']) ?>"><?= admin_h($flash['message']) ?></div><?php endif; ?>
        <section class="pro-content">
<?php
}

function admin_page_footer(array $scripts = []): void
{
    ?>
        </section>
      </div>
      <footer class="footer"><div class="d-sm-flex justify-content-center justify-content-sm-between"><span class="text-muted d-block text-center text-sm-left d-sm-inline-block">© <?= date('Y') ?> · BDG Premium Control Center · V11</span><span class="footer-secure"><?= admin_svg_icon('health') ?> Secure admin session</span></div></footer>
    </div>
  </div>
</div>
<script src="vendors/base/vendor.bundle.base.js"></script>
<script src="js/off-canvas.js"></script>
<script src="js/hoverable-collapse.js"></script>
<script src="js/template.js"></script>
<script src="assets/admin-unified.js?v=20260722-11"></script>
<?php foreach ($scripts as $script): ?><script src="<?= admin_h($script) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php
}
