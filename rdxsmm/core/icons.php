<?php
/** Lightweight inline SVG icon set shared by every admin screen. */
function admin_svg_icon(string $icon, string $class = 'admin-svg-icon'): string
{
    $aliases = [
        'icon-box'=>'dashboard','icon-bar-graph'=>'chart','icon-bar-graph-2'=>'chart',
        'icon-cog'=>'settings','icon-head'=>'user','icon-user-following'=>'users',
        'icon-disc'=>'game','icon-target'=>'target','icon-grid'=>'grid','icon-book'=>'finance',
        'icon-credit-card'=>'card','icon-note'=>'file','icon-star'=>'star','icon-arrow-right'=>'external',
        'icon-power'=>'logout','icon-search'=>'search','icon-globe'=>'globe','icon-speech-bubble'=>'chat',
        'icon-heart'=>'health','icon-menu'=>'menu','icon-circle-check'=>'check','icon-ban'=>'ban',
        'icon-stack'=>'wallet','icon-circle-plus'=>'plus','icon-inbox'=>'deposit','icon-outbox'=>'withdraw',
        'icon-clock'=>'clock','icon-briefcase'=>'briefcase','icon-watch'=>'clock','icon-ribbon'=>'trophy',
        'icon-pie-graph'=>'pie','icon-circle'=>'dot','brand'=>'spark',
    ];
    $key = $aliases[$icon] ?? $icon;
    $paths = [
        'dashboard'=>'<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'chart'=>'<path d="M4 19V9"/><path d="M10 19V5"/><path d="M16 19v-7"/><path d="M22 19H2"/>',
        'settings'=>'<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1v.1h-4v-.1a1.7 1.7 0 0 0-1.1-1.6 1.7 1.7 0 0 0-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-.6-1 1.7 1.7 0 0 0-1-.4h-.1v-4H3A1.7 1.7 0 0 0 4.6 8.5a1.7 1.7 0 0 0-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-.6 1.7 1.7 0 0 0 .4-1v-.1h4V3a1.7 1.7 0 0 0 1.1 1.6 1.7 1.7 0 0 0 1.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.4 9c.16.38.36.73.6 1 .27.3.63.44 1 .4h.1v4H21a1.7 1.7 0 0 0-1.6.6Z"/>',
        'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'users'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'game'=>'<path d="M8 8h8a5 5 0 0 1 4.8 6.4l-1 3.5a2.7 2.7 0 0 1-4.6 1.1l-1.1-1.2a3 3 0 0 0-4.2 0L8.7 19a2.7 2.7 0 0 1-4.6-1.1l-1-3.5A5 5 0 0 1 8 8Z"/><path d="M8 12v4M6 14h4"/><circle cx="16.5" cy="13" r=".8" fill="currentColor" stroke="none"/><circle cx="18.5" cy="15" r=".8" fill="currentColor" stroke="none"/>',
        'target'=>'<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'grid'=>'<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
        'finance'=>'<path d="M3 10 12 4l9 6"/><path d="M5 10v8M9 10v8M15 10v8M19 10v8M3 20h18"/>',
        'card'=>'<rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4"/>',
        'file'=>'<path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5M9 12h6M9 16h6"/>',
        'star'=>'<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2l-5-4.9 6.9-1Z"/>',
        'external'=>'<path d="M14 3h7v7M21 3 10 14"/><path d="M18 13v7H4V6h7"/>',
        'logout'=>'<path d="M10 17l5-5-5-5M15 12H3"/><path d="M14 3h6a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1h-6"/>',
        'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'chat'=>'<path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/><path d="M8 10h8M8 14h5"/>',
        'health'=>'<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/><path d="M7 12h3l1.3-3 2.2 6 1.2-3H17"/>',
        'menu'=>'<path d="M4 7h16M4 12h16M4 17h16"/>',
        'check'=>'<circle cx="12" cy="12" r="9"/><path d="m8 12 2.6 2.6L16.5 9"/>',
        'ban'=>'<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
        'wallet'=>'<path d="M3 6a2 2 0 0 1 2-2h14v16H5a2 2 0 0 1-2-2Z"/><path d="M3 8h16M15 12h6v4h-6a2 2 0 0 1 0-4Z"/>',
        'plus'=>'<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'deposit'=>'<path d="M4 4h16v16H4z"/><path d="m8 10 4 4 4-4M12 5v9"/>',
        'withdraw'=>'<path d="M4 4h16v16H4z"/><path d="m8 9 4-4 4 4M12 5v9"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'briefcase'=>'<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V4h6v3M3 12h18M10 12v2h4v-2"/>',
        'trophy'=>'<path d="M8 4h8v5a4 4 0 0 1-8 0Z"/><path d="M8 6H4v2a4 4 0 0 0 4 4M16 6h4v2a4 4 0 0 1-4 4M12 13v5M8 21h8M9 18h6"/>',
        'pie'=>'<path d="M12 3v9h9A9 9 0 1 1 12 3Z"/><path d="M16 3.8A9 9 0 0 1 20.2 8H16Z"/>',
        'spark'=>'<path d="m12 2 1.7 5.2L19 9l-5.3 1.8L12 16l-1.7-5.2L5 9l5.3-1.8Z"/><path d="m19 15 .8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8Z"/>',
        'chevron'=>'<path d="m9 18 6-6-6-6"/>',
        'eye'=>'<path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/>',
        'dot'=>'<circle cx="12" cy="12" r="4" fill="currentColor" stroke="none"/>',
    ];
    $markup = $paths[$key] ?? $paths['dot'];
    return '<svg class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $markup . '</svg>';
}
