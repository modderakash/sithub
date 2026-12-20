<?php
// Root entry point for cPanel/Apache hosts that prioritize index.php.
// The public application remains the original compiled SPA in index.html.
$htmlFile = __DIR__ . '/index.html';
if (!is_file($htmlFile)) {
    http_response_code(503);
    exit('Application entry file is unavailable.');
}

$maintenance = false;
$siteTitle = 'BDGWin';
$maintenanceMessage = 'We are improving the platform. Please check back shortly.';
try {
    require_once __DIR__ . '/scripthub/conn.php';
    require_once __DIR__ . '/scripthub/app_core.php';
    $siteTitle = trim((string)app_setting('site_title', 'BDGWin')) ?: 'BDGWin';
    $maintenance = !app_setting_bool('site_enabled', true) || app_setting_bool('maintenance_mode', false);
    $maintenanceMessage = trim((string)app_setting('maintenance_message', $maintenanceMessage)) ?: $maintenanceMessage;
} catch (Throwable $e) {
    // A control-center/database problem must not create a blank public page.
    error_log('[root index runtime settings] ' . $e->getMessage());
}

if ($maintenance) {
    $maintenanceFile = __DIR__ . '/maintenance.html';
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    header('Retry-After: 300');
    if (is_file($maintenanceFile)) {
        $template = (string)file_get_contents($maintenanceFile);
        echo str_replace(
            ['{{SITE_TITLE}}', '{{MESSAGE}}', '{{YEAR}}'],
            [htmlspecialchars($siteTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), htmlspecialchars($maintenanceMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), date('Y')],
            $template
        );
    } else {
        echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>Maintenance</title><div style="font:16px system-ui;padding:50px;text-align:center">The platform is temporarily under maintenance.</div>';
    }
    exit;
}

$html = (string)file_get_contents($htmlFile);
if ($html !== '') {
    $safeTitle = htmlspecialchars($siteTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = preg_replace('~<title>.*?</title>~is', '<title>' . $safeTitle . '</title>', $html, 1) ?: $html;
}
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Thu, 01 Jan 1970 00:00:00 GMT');
echo $html;
