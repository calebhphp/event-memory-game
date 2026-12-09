<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

const PIN_MAX_FAILS = 5;
const PIN_LOCK_SECONDS = 60;

if (is_post() && isset($_POST['logout'])) {
    require_csrf();
    unset($_SESSION['admin']);
    redirect('/admin/index.php');
}

$error = null;
if (is_post() && isset($_POST['pin'])) {
    require_csrf();
    // The counter lives in the database, not the session, so clearing cookies does not reset it.
    $lockedUntil = (int) (db()->query("SELECT value FROM settings WHERE key = 'pin_locked_until'")->fetchColumn() ?: 0);
    $fails = (int) (db()->query("SELECT value FROM settings WHERE key = 'pin_fails'")->fetchColumn() ?: 0);
    if ($lockedUntil > time()) {
        $error = t('admin.login.locked', ['seconds' => $lockedUntil - time()]);
    } elseif (hash_equals($config['admin_pin'], (string) $_POST['pin'])) {
        set_setting('pin_fails', '0');
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        redirect('/admin/index.php');
    } else {
        $fails++;
        if ($fails >= PIN_MAX_FAILS) {
            set_setting('pin_locked_until', (string) (time() + PIN_LOCK_SECONDS));
            $fails = 0;
        }
        set_setting('pin_fails', (string) $fails);
        $error = t('admin.login.wrong');
    }
}

if (!is_admin()) {
    ?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(t('admin.login.title')) ?> | <?= e(t('admin.title')) ?></title><link rel="stylesheet" href="/admin.css"></head>
<body class="login"><main><form method="post" class="panel login-box">
  <?= csrf_field() ?>
  <h1><?= icon('lock', 28) ?><?= e(t('admin.login.title')) ?></h1>
  <label for="pin"><?= e(t('admin.login.pin')) ?></label>
  <input id="pin" name="pin" type="password" inputmode="numeric" autocomplete="off" required autofocus<?= $error ? ' aria-invalid="true" aria-describedby="pin-error"' : '' ?>>
  <?php if ($error) { ?><p class="flash flash-error" id="pin-error" role="alert"><?= icon('alert', 20) ?><span><?= e($error) ?></span></p><?php } ?>
  <button class="btn"><?= e(t('admin.login.submit')) ?></button>
</form></main></body></html>
    <?php
    exit;
}

$s = Repo::stats(db(), theme_key());
$dash = t('admin.none');
$tiles = [
    [t('admin.stats.plays'), (string) $s['plays'], t('admin.stats.plays_note', ['now' => $s['playing_now']])],
    [t('admin.stats.completion'), $s['completion_rate'] === null ? $dash : str_replace('.', ',', (string) $s['completion_rate']) . '%', t('admin.stats.completion_note', ['won' => $s['won'], 'lost' => $s['lost'], 'abandoned' => $s['abandoned']])],
    [t('admin.stats.avg_time'), $s['avg_win_seconds'] === null ? $dash : format_clock($s['avg_win_seconds']), t('admin.stats.avg_time_note')],
    [t('admin.stats.hardest'), $s['hardest_pair']['title'] ?? $dash, $s['hardest_pair'] ? t('admin.stats.hardest_note', ['n' => str_replace('.', ',', (string) $s['hardest_pair']['misses_per_game'])]) : t('admin.stats.no_data')],
];
$maxHour = max([1, ...array_values($s['plays_by_hour'])]);
$maxMiss = max([0.01, ...array_column($s['pairs'], 'misses_per_game')]);

admin_top(t('admin.nav.stats'), 'stats');
?>
<p class="sub"><?= e(t('admin.stats.live')) ?></p>
<div class="tiles">
  <?php foreach ($tiles as [$label, $value, $note]) { ?>
    <div class="panel tile"><h2><?= e($label) ?></h2><p class="value"><?= e($value) ?></p><p class="note"><?= e($note) ?></p></div>
  <?php } ?>
</div>

<div class="cols">
  <section class="panel">
    <h2><?= e(t('admin.stats.by_hour')) ?></h2>
    <?php if ($s['plays_by_hour'] === []) { ?>
      <p class="note"><?= e(t('admin.stats.no_data')) ?></p>
    <?php } else {
        $n = count($s['plays_by_hour']);
        $slot = 520 / max($n, 6);
        $i = 0; ?>
      <svg class="chart" viewBox="0 0 520 190" role="img" aria-label="<?= e(t('admin.stats.by_hour')) ?>">
        <line x1="0" y1="160" x2="520" y2="160" class="axis"/>
        <?php foreach ($s['plays_by_hour'] as $hour => $plays) {
            $h = round($plays / $maxHour * 130);
            $x = $i++ * $slot + $slot * .2; ?>
          <rect x="<?= round($x, 1) ?>" y="<?= 160 - $h ?>" width="<?= round($slot * .6, 1) ?>" height="<?= $h ?>" rx="3" class="bar"/>
          <text x="<?= round($x + $slot * .3, 1) ?>" y="<?= 152 - $h ?>" text-anchor="middle" class="val"><?= $plays ?></text>
          <text x="<?= round($x + $slot * .3, 1) ?>" y="180" text-anchor="middle" class="tick"><?= e($hour) ?>h</text>
        <?php } ?>
      </svg>
    <?php } ?>
  </section>

  <section class="panel">
    <h2><?= e(t('admin.stats.pairs')) ?></h2>
    <?php if ($s['pairs'] === []) { ?>
      <p class="note"><?= e(t('admin.stats.no_data')) ?></p>
    <?php } else { ?>
      <table class="bars">
        <thead><tr><th scope="col"><?= e(t('admin.cards.title_field')) ?></th><th scope="col" colspan="2"><?= e(t('admin.stats.misses_per_game')) ?></th></tr></thead>
        <tbody>
          <?php foreach ($s['pairs'] as $pair) { ?>
            <tr><th scope="row"><?= e($pair['title']) ?></th>
              <td class="track"><svg viewBox="0 0 100 10" preserveAspectRatio="none" aria-hidden="true"><rect width="<?= round($pair['misses_per_game'] / $maxMiss * 100, 1) ?>" height="10" rx="2" class="bar"/></svg></td>
              <td class="num"><?= e(str_replace('.', ',', number_format($pair['misses_per_game'], 2))) ?></td></tr>
          <?php } ?>
        </tbody>
      </table>
    <?php } ?>
  </section>
</div>

<section class="panel export">
  <div>
    <h2><?= e(t('admin.export.title')) ?></h2>
    <p><?= e(t('admin.export.text', ['opted' => $s['opted_in'], 'signups' => $s['signups']])) ?></p>
  </div>
  <form method="post" action="/admin/export.php"><?= csrf_field() ?><button class="btn"><?= icon('download', 20) ?><?= e(t('admin.export.button')) ?></button></form>
</section>
<?php
admin_bottom();
