<?php

declare(strict_types=1);

/**
 * Kiosk page shell. $idle turns on the inactivity reset: after the configured
 * seconds without a touch the visitor is asked once, then the kiosk returns to the start screen.
 */
function kiosk_top(string $title, string $screen, bool $idle = true, string $headerRight = ''): void
{
    global $config;
    $theme = theme();
    // Demo mode only: ?still=1 skips every animation so a screenshot shows the final frame.
    $still = $config['demo'] && isset($_GET['still']);
    echo '<!doctype html><html lang="pt-BR" data-theme="' . e(theme_key()) . '"' . ($still ? ' class="is-still"' : '') . '><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($title) . ' | ' . e($theme['event']) . '</title>'
        . '<link rel="stylesheet" href="/style.css"></head>'
        . '<body class="screen-' . e($screen) . '" data-csrf="' . csrf_token() . '" data-egg="' . e(t('egg.unlocked')) . '"' . ($idle ? ' data-idle="' . (int) setting('idle_seconds') . '"' : '') . '>'
        . '<header class="bar"><div class="brand"><strong>' . e($theme['event']) . '</strong><span>' . e($theme['host']) . '</span></div>'
        . $headerRight . '</header>';
}

function kiosk_bottom(): void
{
    echo '<div class="idle" id="idle" role="alertdialog" aria-modal="true" aria-labelledby="idle-title" hidden>'
        . '<div class="idle-box"><h2 id="idle-title">' . e(t('idle.title')) . '</h2>'
        . '<p>' . t('idle.text', ['seconds' => '<strong id="idle-count">10</strong>']) . '</p>'
        . '<button type="button" class="btn btn-primary" id="idle-stay">' . e(t('idle.stay')) . '</button></div></div>'
        . '<script src="/app.js" defer></script></body></html>';
}

/** One playing card. A closed card carries no content: the server sends it only when the card is flipped. */
function card_html(int $pos, ?array $card, bool $matched): string
{
    $open = $card !== null;
    $label = $open
        ? t($matched ? 'card.label_matched' : 'card.label_open', ['n' => $pos + 1, 'title' => $card['title']])
        : t('card.label_closed', ['n' => $pos + 1]);

    return '<button type="button" class="card' . ($open ? ' is-open' : '') . ($matched ? ' is-matched' : '') . '" data-pos="' . $pos . '"'
        . ' aria-label="' . e($label) . '"' . ($matched ? ' aria-disabled="true"' : '') . '>'
        . '<span class="card-inner"><span class="card-back"><span class="card-num">' . ($pos + 1) . '</span></span>'
        . '<span class="card-face">' . ($open ? card_face_html($card) : '') . '</span></span>'
        . '<span class="card-badge badge-ok">' . icon('check', 18) . e(t('card.badge_matched')) . '</span>'
        . '<span class="card-badge badge-miss">' . icon('x', 18) . e(t('card.badge_miss')) . '</span></button>';
}

function card_face_html(array $card): string
{
    $url = card_image_url($card['image'] ?? null);
    $art = $url !== null
        ? '<img src="' . e($url) . '" alt="">'
        : '<span class="card-mono" aria-hidden="true">' . e(mb_strtoupper(mb_substr($card['title'], 0, 1))) . '</span>';

    return $art . '<span class="card-title">' . e($card['title']) . '</span>';
}

function format_clock(int $seconds): string
{
    return intdiv($seconds, 60) . ':' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
}

function admin_top(string $title, string $active): void
{
    global $config;
    $theme = theme();
    $nav = [
        'stats'    => ['/admin/index.php', 'chart', t('admin.nav.stats')],
        'cards'    => ['/admin/cards.php', 'cards', t('admin.nav.cards')],
        'ai'       => ['/admin/ai.php', 'quote', t('admin.nav.ai')],
        'report'   => ['/admin/report.php', 'document', t('admin.nav.report')],
        'settings' => ['/admin/settings.php', 'sliders', t('admin.nav.settings')],
    ];
    echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . ($active === 'stats' ? '<meta http-equiv="refresh" content="20">' : '')
        . '<title>' . e($title) . ' | ' . e(t('admin.title')) . '</title>'
        . '<link rel="stylesheet" href="/admin.css"></head><body>'
        . '<div class="shell"><nav class="side" aria-label="' . e(t('admin.title')) . '">'
        . '<div class="side-brand"><strong>' . e(t('admin.title')) . '</strong><span>' . e($theme['event']) . '</span></div><ul>';
    foreach ($nav as $key => [$href, $icon, $label]) {
        echo '<li><a href="' . $href . '"' . ($key === $active ? ' aria-current="page"' : '') . '>' . icon($icon, 20) . '<span>' . e($label) . '</span></a></li>';
    }
    echo '</ul><div class="side-foot">';
    if ($config['demo']) {
        echo '<p class="demo-note">' . icon('alert', 18) . '<span>' . e(t('admin.demo_mode')) . '</span></p>';
    } else {
        echo '<form method="post" action="/admin/index.php">' . csrf_field() . '<button class="link" name="logout" value="1">' . icon('logout', 20) . '<span>' . e(t('admin.logout')) . '</span></button></form>';
    }
    echo '<a href="/index.php">' . icon('play', 20) . '<span>' . e(t('admin.open_kiosk')) . '</span></a></div></nav><main class="main">';
    echo '<h1>' . e($title) . '</h1>';
    if ($flash = flash()) {
        echo '<p class="flash flash-' . e($flash['kind']) . '" role="status">' . icon($flash['kind'] === 'ok' ? 'check' : 'alert', 20) . '<span>' . e($flash['message']) . '</span></p>';
    }
}

function admin_bottom(): void
{
    echo '</main></div></body></html>';
}

/** Small label that says whether a card is a draft, approved or archived. Icon plus word, never color alone. */
function status_chip(string $status): string
{
    $icon = ['rascunho' => 'pencil', 'aprovada' => 'check', 'arquivada' => 'x'][$status];

    return '<span class="chip chip-' . e($status) . '">' . icon($icon, 16) . e(t('status.' . $status)) . '</span>';
}
