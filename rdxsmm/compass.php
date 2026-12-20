<?php
/**
 * Single shared admin navigation used by every authenticated admin page.
 * Keep this file as the only sidebar source so pages cannot drift into
 * different themes/navigation structures.
 */
require_once __DIR__ . '/core/icons.php';
$permissions = function_exists('admin_permissions_empty') ? admin_permissions_empty() : [];
foreach (($GLOBALS['admin_permissions'] ?? []) as $key => $value) {
    if (array_key_exists($key, $permissions)) {
        $permissions[$key] = (int)$value === 1 ? 1 : 0;
    }
}

$currentPage = basename((string)($_SERVER['PHP_SELF'] ?? ''));

$navSections = [];
if (($permissions['dashboard'] ?? 0) === 1) {
    $navSections['OVERVIEW'] = [
        'type' => 'links',
        'items' => [
            ['dashboard.php', 'Dashboard', 'icon-box'],
            ['reports.php', 'Reports', 'icon-bar-graph'],
        ],
    ];
}

$controlGroups = [];
if (($permissions['managegame'] ?? 0) === 1) {
    $controlGroups[] = [
        'id' => 'nav-platform', 'label' => 'Platform Controls', 'icon' => 'icon-cog',
        'items' => [
            ['pro_settings.php', 'Feature Settings'],
            ['feature_hub.php', 'Feature Center'],
            ['security_center.php', 'Security Center'],
            ['system_health.php', 'System Health'],
        ],
    ];
}
if (($permissions['users'] ?? 0) === 1) {
    $controlGroups[] = [
        'id' => 'nav-user-core', 'label' => 'Users', 'icon' => 'icon-head',
        'items' => [
            ['users_center.php', 'Add / Manage Users'],
            ['manage_user.php', 'Legacy User List'],
            ['user_intelligence.php', 'User Intelligence'],
            ['activity_center.php', 'User Activity'],
            ['bannedusers.php', 'Banned Users'],
            ['autobanuser.php', 'Same IP Check'],
        ],
    ];
    $controlGroups[] = [
        'id' => 'nav-user-growth', 'label' => 'Agents & Growth', 'icon' => 'icon-user-following',
        'items' => [
            ['agents_center.php', 'Add / Manage Agents'],
            ['referrals.php', 'Referral Manager'],
            ['vip_manager.php', 'VIP Manager'],
            ['demouser.php', 'Demo Users'],
        ],
    ];
}
if ($controlGroups) {
    $navSections['CONTROL CENTER'] = ['type' => 'groups', 'groups' => $controlGroups];
}

if ($permissions['wingomanager'] === 1) {
    $navSections['WINGO GAMES'] = [
        'type' => 'group', 'id' => 'nav-wingo', 'label' => 'WinGo Manager', 'icon' => 'icon-disc',
        'items' => [
            ['game_control_center.php#WinGo_30S', 'Unified WinGo Control'],
            ['wingo10min.php', 'WinGo 30 Sec'],
            ['wingo1min.php', 'WinGo 1 Min'],
            ['wingo3min.php', 'WinGo 3 Min'],
            ['wingo5min.php', 'WinGo 5 Min'],
        ],
    ];
}

if ($permissions['trxwingomanager'] === 1) {
    $navSections['TRX WINGO GAMES'] = [
        'type' => 'group', 'id' => 'nav-trxwingo', 'label' => 'TrxWinGo Manager', 'icon' => 'icon-target',
        'items' => [
            ['game_control_center.php#TrxWinGo_1M', 'TrxWinGo 1 Min'],
            ['game_control_center.php#TrxWinGo_3M', 'TrxWinGo 3 Min'],
            ['game_control_center.php#TrxWinGo_5M', 'TrxWinGo 5 Min'],
            ['game_control_center.php#TrxWinGo_10M', 'TrxWinGo 10 Min'],
        ],
    ];
}

if ($permissions['k3manager'] === 1) {
    $navSections['K3 GAMES'] = [
        'type' => 'group', 'id' => 'nav-k3', 'label' => 'K3 Manager', 'icon' => 'icon-disc',
        'items' => [
            ['game_control_center.php#K3_1M', 'Unified K3 Control'],
            ['k31min.php', 'K3 1 Min'],
            ['k33min.php', 'K3 3 Min'],
            ['k35min.php', 'K3 5 Min'],
            ['k310min.php', 'K3 10 Min'],
        ],
    ];
}

if ($permissions['5dmanager'] === 1) {
    $navSections['5D GAMES'] = [
        'type' => 'group', 'id' => 'nav-5d', 'label' => '5D Manager', 'icon' => 'icon-grid',
        'items' => [
            ['game_control_center.php#D5_1M', 'Unified 5D Control'],
            ['5d1min.php', '5D 1 Min'],
            ['5d3min.php', '5D 3 Min'],
            ['5d5min.php', '5D 5 Min'],
            ['5d10min.php', '5D 10 Min'],
        ],
    ];
}

if ($permissions['motoracingmanager'] === 1) {
    $navSections['MOTO RACING'] = [
        'type' => 'group', 'id' => 'nav-moto', 'label' => 'Moto Racing Manager', 'icon' => 'icon-target',
        'items' => [
            ['game_control_center.php#MotoRace_1M', 'Moto Racing 1 Min'],
        ],
    ];
}

if ($permissions['finance'] === 1) {
    $navSections['FINANCE'] = [
        'type' => 'groups',
        'groups' => [
            [
                'id' => 'nav-finance-ops', 'label' => 'Finance Operations', 'icon' => 'icon-book',
                'items' => [
                    ['finance_center.php', 'Finance Center'],
                    ['deposits.php', 'Deposits: All Status'],
                    ['manual_deposits.php', 'Manual Deposits'],
                    ['withdrawals.php', 'Withdrawals: All Status'],
                    ['payment_methods.php', 'Payment Methods'],
                ],
            ],
            [
                'id' => 'nav-payment-setup', 'label' => 'Payment Setup', 'icon' => 'icon-credit-card',
                'items' => [
                    ['addupi.php', 'UPI Accounts'],
                    ['addupiimg.php', 'UPI QR Images'],
                    ['usdtkids.php', 'USDT Rate'],
                    ['addusdt.php', 'USDT Accounts'],
                    ['addimgusdt_2.php', 'USDT Images'],
                ],
            ],
        ],
    ];
}

if ($permissions['support'] === 1) {
    $navSections['SUPPORT'] = [
        'type' => 'groups',
        'groups' => [
            [
                'id' => 'nav-support', 'label' => 'Customer Support', 'icon' => 'icon-head',
                'items' => [
                    ['live_chat.php', 'Live Chat'],
                    ['manage_support.php', 'All Support Tickets'],
                    ['manage_support.php?category=deposit_not_received', 'Deposit Problems'],
                    ['manage_support.php?category=withdrawal_problem', 'Withdrawal Problems'],
                    ['manage_support.php?category=game_problem', 'Game Problems'],
                ],
            ],
            [
                'id' => 'nav-customer-data', 'label' => 'Customer Data', 'icon' => 'icon-note',
                'items' => [
                    ['bank_accounts.php', 'Bank / IFSC Requests'],
                    ['site_messages.php', 'Site Messages'],
                    ['notifications.php', 'Notifications'],
                ],
            ],
        ],
    ];
}

if ($permissions['managegame'] === 1) {
    $navSections['REWARDS & SYSTEM'] = [
        'type' => 'groups',
        'groups' => [
            [
                'id' => 'nav-growth', 'label' => 'Rewards & Growth', 'icon' => 'icon-star',
                'items' => [
                    ['userbonus.php', 'Bonus Manager'],
                    ['channel_bonus.php', 'Channel Bonus'],
                    ['manage_salary.php', 'Daily Salary'],
                    ['addgiftcode.php', 'Gift Codes'],
                    ['spin_manager.php', 'Spin Manager'],
                ],
            ],
            [
                'id' => 'nav-system', 'label' => 'System Administration', 'icon' => 'icon-cog',
                'items' => [
                    ['abmain.php', 'Site Maintenance'],
                    ['adminpass.php', 'Admin Password'],
                    ['audit_logs.php', 'Audit Logs'],
                    ['v9_upgrade.php', 'V11 Install Status'],
                    ['addadmin.php', 'Admin Accounts & Roles'],
                    ['legacy.php', 'Legacy Module Hub'],
                ],
            ],
        ],
    ];
}

$navSections['WEBSITE'] = [
    'type' => 'links',
    'items' => [
        ['../support-center.php', 'Support Center Preview', 'icon-head'],
        ['../', 'Open Website', 'icon-arrow-right'],
        ['logout.php', 'Logout', 'icon-power'],
    ],
];

function admin_nav_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function admin_nav_link(string $href, string $label, string $icon = 'icon-circle'): void
{
    global $currentPage;
    $targetPage = basename((string)(parse_url($href, PHP_URL_PATH) ?? $href));
    $active = $currentPage === $targetPage ? ' active' : '';
    echo '<li class="nav-item"><a class="nav-link' . $active . '" href="' . admin_nav_escape($href) . '">' . admin_svg_icon($icon, 'admin-svg-icon menu-icon') . '<span class="menu-title">' . admin_nav_escape($label) . '</span></a></li>';
}

function admin_nav_group(array $group): void
{
    global $currentPage;
    $items = $group['items'] ?? [];
    $activePages = array_map(static fn($item) => basename((string)(parse_url((string)$item[0], PHP_URL_PATH) ?? $item[0])), $items);
    $isOpen = in_array($currentPage, $activePages, true);
    $id = (string)$group['id'];
    $label = (string)$group['label'];
    $icon = (string)($group['icon'] ?? 'icon-grid');

    echo '<li class="nav-item admin-nav-group' . ($isOpen ? ' active' : '') . '">';
    echo '<a class="nav-link" data-toggle="collapse" href="#' . admin_nav_escape($id) . '" aria-expanded="' . ($isOpen ? 'true' : 'false') . '" aria-controls="' . admin_nav_escape($id) . '">';
    echo admin_svg_icon($icon, 'admin-svg-icon menu-icon') . '<span class="menu-title">' . admin_nav_escape($label) . '</span>' . admin_svg_icon('chevron', 'admin-svg-icon menu-arrow') . '</a>';
    echo '<div class="collapse' . ($isOpen ? ' show' : '') . '" id="' . admin_nav_escape($id) . '"><ul class="nav flex-column sub-menu">';
    foreach ($items as $item) {
        $href = (string)$item[0];
        $itemLabel = (string)$item[1];
        $targetPage = basename((string)(parse_url($href, PHP_URL_PATH) ?? $href));
        $active = $currentPage === $targetPage ? ' active' : '';
        echo '<li class="nav-item"><a class="nav-link' . $active . '" href="' . admin_nav_escape($href) . '">' . admin_nav_escape($itemLabel) . '</a></li>';
    }
    echo '</ul></div></li>';
}
?>
<ul class="nav admin-unified-nav" id="adminUnifiedNav">
<?php foreach ($navSections as $caption => $section): ?>
    <li class="admin-nav-caption"><?= admin_nav_escape($caption) ?></li>
    <?php if (($section['type'] ?? '') === 'links'): ?>
        <?php foreach (($section['items'] ?? []) as $item) admin_nav_link((string)$item[0], (string)$item[1], (string)($item[2] ?? 'icon-circle')); ?>
    <?php elseif (($section['type'] ?? '') === 'group'): ?>
        <?php admin_nav_group($section); ?>
    <?php elseif (($section['type'] ?? '') === 'groups'): ?>
        <?php foreach (($section['groups'] ?? []) as $group) admin_nav_group($group); ?>
    <?php endif; ?>
<?php endforeach; ?>
</ul>
