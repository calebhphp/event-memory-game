<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if ($config['demo'] && isset($_GET['demo'])) {
    $_SESSION['game_id'] = demo_game(db(), theme_key(), 'mid');
}

$game = isset($_SESSION['game_id']) ? Repo::game(db(), (int) $_SESSION['game_id']) : null;
if ($game === null) {
    redirect('/index.php');
}
if ($game['status'] !== 'playing') {
    redirect('/result.php');
}

$theme = theme();
$state = $game['state'];
$cards = Repo::cardsByIds(db(), array_merge($state['matched'], array_map(static fn (int $pos): int => $state['deck'][$pos], $state['open'])));
$total = (int) $game['pairs_total'];
$found = count($state['matched']);
$left = Repo::secondsLeft($game);
$streak = (int) ($state['streak'] ?? 0);
$latest = $found > 0 ? $cards[end($state['matched'])] : null;
$firstName = explode(' ', Game::maskName($game['player_name']))[0];

$pips = '';
for ($i = 0; $i < $state['max_errors']; $i++) {
    $pips .= '<span class="pip' . ($i < $state['errors'] ? ' is-used' : '') . '">' . icon('x', 14) . '</span>';
}
$hud = '<div class="hud">'
    . '<div class="hud-item">' . icon('user') . '<span class="hud-label">' . e(t('play.player')) . '</span><strong>' . e($firstName) . '</strong></div>'
    . '<div class="hud-item" id="hud-time">' . icon('clock') . '<span class="hud-label">' . e(t('play.time')) . '</span><strong id="clock">' . format_clock($left) . '</strong></div>'
    . '<div class="hud-item">' . icon('x') . '<span class="hud-label">' . e(t('play.errors')) . '</span><strong><span id="errors">' . $state['errors'] . '</span> ' . e(t('of')) . ' ' . $state['max_errors'] . '</strong><span class="pips" id="pips" aria-hidden="true">' . $pips . '</span></div>'
    . '<div class="hud-item">' . icon('pairs') . '<span class="hud-label">' . e(t('play.pairs')) . '</span><strong><span id="found">' . $found . '</span> ' . e(t('of')) . ' ' . $total . '</strong></div>'
    . '</div>';

$strings = [];
foreach (['card.label_closed', 'card.label_open', 'card.label_matched', 'play.say_match', 'play.say_miss', 'play.say_last_error', 'play.error_network'] as $key) {
    $strings[$key] = t($key);
}

kiosk_top(t('play.title'), 'play', true, $hud);
?>
<main class="play" id="game" data-left="<?= $left ?>" data-strings="<?= e(json_encode($strings, JSON_UNESCAPED_UNICODE)) ?>">
  <h1 class="sr-only"><?= e(t('play.title')) ?></h1>
  <div class="board board-<?= count($state['deck']) ?>" id="board">
    <?php foreach ($state['deck'] as $pos => $pairId) {
        $matched = in_array($pairId, $state['matched'], true);
        $open = $matched || (!$state['mismatch'] && in_array($pos, $state['open'], true));
        echo card_html($pos, $open ? $cards[$pairId] : null, $matched);
    } ?>
  </div>

  <aside class="rail" aria-labelledby="rail-title">
    <div class="rail-head">
      <h2 id="rail-title"><?= e($theme['rail']) ?></h2>
      <p class="streak" id="streak"<?= $streak >= 2 ? '' : ' hidden' ?>><?= e(t('play.streak')) ?> <b>&times;<span id="streak-n"><?= $streak ?></span></b></p>
    </div>
    <div class="latest<?= $latest ? '' : ' is-empty' ?>" id="latest" aria-live="polite">
      <?php if ($latest) { ?>
        <?= card_face_html($latest) ?><p><?= e($latest['fact']) ?></p>
      <?php } else { ?>
        <p><?= e(t('play.rail_empty')) ?></p>
      <?php } ?>
    </div>
    <ol class="found" id="found-list">
      <?php foreach ($state['matched'] as $pairId) { ?>
        <li><?= icon('check', 20) ?><span><?= e($cards[$pairId]['title']) ?></span></li>
      <?php } ?>
    </ol>
    <?php if ($theme['disclaimer'] !== '') { ?><p class="fine"><?= e($theme['disclaimer']) ?></p><?php } ?>
  </aside>
  <p class="sr-only" id="announcer" role="status" aria-live="assertive"></p>
</main>
<?php
kiosk_bottom();
