<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Arriving here always ends the previous visit: an unfinished game is marked as abandoned.
if (isset($_SESSION['game_id']) && ($previous = Repo::game(db(), (int) $_SESSION['game_id']))) {
    Repo::abandon(db(), $previous);
}
unset($_SESSION['game_id'], $_SESSION['player_id']);

$theme = theme();
$cards = array_slice(Repo::approvedCards(db(), theme_key()), 0, 2);
$top = Repo::leaderboard(db(), theme_key(), date('Y-m-d'), 3);

kiosk_top(t('attract.title'), 'attract', false);
?>
<main class="attract">
  <svg class="trace" viewBox="0 0 1200 60" preserveAspectRatio="none" aria-hidden="true"><path d="M0 36h640l12-8 12 8h28l10-30 14 50 12-20h36l14-12 14 12h120l12-8 12 8h28l10-30 14 50 12-20h36l14-12 14 12H1200" pathLength="1"/></svg>
  <div class="attract-copy">
    <h1><?= e($theme['headline']) ?></h1>
    <p class="lead"><?= e($theme['pitch']) ?></p>
    <a class="btn btn-primary btn-xl" href="/register.php"><?= icon('play', 32) ?><?= e(t('attract.cta')) ?></a>
  </div>

  <div class="attract-stage" aria-hidden="true">
    <div class="fan">
      <span class="card fan-a"><span class="card-inner"><span class="card-back"><span class="card-num">1</span></span><span class="card-face"></span></span></span>
      <?php foreach ($cards as $i => $card) { ?>
      <span class="card is-open fan-<?= $i === 0 ? 'b' : 'c' ?>"><span class="card-inner"><span class="card-back"><span class="card-num"><?= $i + 2 ?></span></span><span class="card-face"><?= card_face_html($card) ?></span></span></span>
      <?php } ?>
      <span class="card fan-d"><span class="card-inner"><span class="card-back"><span class="card-num">4</span></span><span class="card-face"></span></span></span>
    </div>
  </div>

  <section class="attract-rank" aria-labelledby="rank-title">
    <h2 id="rank-title"><?= icon('trophy', 28) ?><?= e(t('attract.rank_title')) ?></h2>
    <?php if ($top === []) { ?>
      <p><?= e(t('attract.rank_empty')) ?></p>
    <?php } else { ?>
      <ol>
        <?php foreach ($top as $i => $row) { ?>
          <li><span class="pos"><?= $i + 1 ?>º</span><span class="who"><?= e($row['name']) ?></span><span class="pts"><?= e(t('points_short', ['n' => $row['score']])) ?></span></li>
        <?php } ?>
      </ol>
    <?php } ?>
    <a class="btn btn-quiet" href="/ranking.php"><?= e(t('attract.rank_link')) ?><?= icon('arrow') ?></a>
  </section>
</main>
<?php
kiosk_bottom();
