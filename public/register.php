<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$theme = theme();
$pairs = Game::GRIDS[setting('grid')];
$values = ['name' => '', 'email' => '', 'marketing' => false];
$errors = [];

if (is_post()) {
    require_csrf();
    $values = [
        'name'      => trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? ''))),
        'email'     => trim((string) ($_POST['email'] ?? '')),
        'marketing' => isset($_POST['marketing']),
    ];
    if (mb_strlen($values['name']) < 2 || mb_strlen($values['name']) > 80) {
        $errors['name'] = t('register.error.name');
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 160) {
        $errors['email'] = t('register.error.email');
    }
    if (!isset($_POST['privacy'])) {
        $errors['privacy'] = t('register.error.privacy');
    }

    if ($errors === []) {
        $playerId = Repo::createPlayer(db(), $values['name'], $values['email'], $values['marketing']);
        $gameId = Repo::startGame(db(), $playerId, theme_key(), $pairs, (int) setting('max_errors'), (int) setting('time_limit'));
        if ($gameId === null) {
            $errors['form'] = t('register.error.no_cards');
        } else {
            session_regenerate_id(true);
            $_SESSION['player_id'] = $playerId;
            $_SESSION['game_id'] = $gameId;
            redirect('/play.php');
        }
    }
}

$field = static fn (string $name): string => isset($errors[$name])
    ? '<p class="field-error" id="' . $name . '-error">' . icon('alert', 20) . e($errors[$name]) . '</p>' : '';
$invalid = static fn (string $name): string => isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';

kiosk_top(t('register.title'), 'register', true, '<a class="btn btn-quiet" href="/index.php">' . icon('back') . e(t('back')) . '</a>');
?>
<main class="register">
  <div class="register-copy">
    <h1><?= e(t('register.title')) ?></h1>
    <p class="lead"><?= e(t('register.lead')) ?></p>
    <ul class="rules">
      <li><?= icon('pairs', 32) ?><span><?= e(t('register.rule_pairs', ['n' => $pairs])) ?></span></li>
      <li><?= icon('clock', 32) ?><span><?= e(t('register.rule_time', ['n' => setting('time_limit')])) ?></span></li>
      <li><?= icon('x', 32) ?><span><?= e(t('register.rule_errors', ['n' => setting('max_errors')])) ?></span></li>
    </ul>
  </div>

  <form class="form" method="post" action="/register.php" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <?php if (isset($errors['form'])) { ?><p class="field-error" role="alert"><?= icon('alert', 20) ?><?= e($errors['form']) ?></p><?php } ?>

    <div class="field">
      <label for="name"><?= e(t('register.name')) ?></label>
      <input id="name" name="name" type="text" maxlength="80" required autocomplete="off" autocapitalize="words" value="<?= e($values['name']) ?>"<?= $invalid('name') ?>>
      <?= $field('name') ?>
    </div>
    <div class="field">
      <label for="email"><?= e(t('register.email')) ?></label>
      <input id="email" name="email" type="email" maxlength="160" required autocomplete="off" inputmode="email" value="<?= e($values['email']) ?>"<?= $invalid('email') ?>>
      <?= $field('email') ?>
    </div>

    <label class="check">
      <input type="checkbox" name="privacy" required<?= isset($_POST['privacy']) ? ' checked' : '' ?><?= $invalid('privacy') ?>>
      <span class="box"><?= icon('check', 24) ?></span>
      <span><?= e(t('register.privacy')) ?> <small><?= e(t('register.privacy_note')) ?></small></span>
    </label>
    <?= $field('privacy') ?>
    <label class="check">
      <input type="checkbox" name="marketing"<?= $values['marketing'] ? ' checked' : '' ?>>
      <span class="box"><?= icon('check', 24) ?></span>
      <span><?= e(t('register.marketing', ['host' => $theme['host']])) ?> <small><?= e(t('register.optional')) ?></small></span>
    </label>

    <button class="btn btn-primary btn-xl" type="submit"><?= e(t('register.submit')) ?><?= icon('arrow', 28) ?></button>
  </form>
</main>
<?php
kiosk_bottom();
