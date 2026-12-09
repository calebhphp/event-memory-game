<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

require_admin();

$limits = ['max_errors' => [2, 12], 'time_limit' => [30, 300], 'idle_seconds' => [15, 120]];

if (is_post()) {
    require_csrf();
    $theme = (string) ($_POST['theme'] ?? '');
    $grid = (string) ($_POST['grid'] ?? '');
    $ok = isset(themes()[$theme], Game::GRIDS[$grid]);
    foreach ($limits as $key => [$min, $max]) {
        $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        $ok = $ok && $value !== false;
    }
    if ($ok) {
        set_setting('theme', $theme);
        set_setting('grid', $grid);
        foreach (array_keys($limits) as $key) {
            set_setting($key, (string) (int) $_POST[$key]);
        }
        unset($_SESSION['demo_theme']);
        flash(t('admin.settings.saved'));
    } else {
        flash(t('admin.settings.invalid'), 'error');
    }
    redirect('/admin/settings.php');
}

admin_top(t('admin.nav.settings'), 'settings');
?>
<form method="post" class="panel form narrow">
  <?= csrf_field() ?>
  <div class="field">
    <label for="theme"><?= e(t('admin.settings.theme')) ?></label>
    <select id="theme" name="theme">
      <?php foreach (themes() as $key => $theme) { ?>
        <option value="<?= e($key) ?>"<?= $key === setting('theme') ? ' selected' : '' ?>><?= e($theme['label']) ?>: <?= e($theme['event']) ?></option>
      <?php } ?>
    </select>
    <p class="note"><?= e(t('admin.settings.theme_note')) ?></p>
  </div>
  <fieldset class="field">
    <legend><?= e(t('admin.settings.grid')) ?></legend>
    <?php foreach (Game::GRIDS as $grid => $pairs) { ?>
      <label class="radio"><input type="radio" name="grid" value="<?= $grid ?>"<?= $grid === setting('grid') ? ' checked' : '' ?>> <?= e(t('admin.settings.grid_option', ['grid' => $grid, 'pairs' => $pairs])) ?></label>
    <?php } ?>
  </fieldset>
  <?php foreach ($limits as $key => [$min, $max]) { ?>
    <div class="field">
      <label for="<?= $key ?>"><?= e(t('admin.settings.' . $key)) ?></label>
      <input id="<?= $key ?>" name="<?= $key ?>" type="number" min="<?= $min ?>" max="<?= $max ?>" required value="<?= e(setting($key)) ?>">
      <p class="note"><?= e(t('admin.settings.range', ['min' => $min, 'max' => $max])) ?></p>
    </div>
  <?php } ?>
  <button class="btn"><?= e(t('admin.save')) ?></button>
</form>
<?php
admin_bottom();
