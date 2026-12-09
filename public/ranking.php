<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$rows = Repo::leaderboard(db(), theme_key(), date('Y-m-d'), 8);
$mine = (int) ($_SESSION['game_id'] ?? 0);

kiosk_top(t('ranking.title'), 'ranking', true, '<a class="btn btn-quiet" href="/index.php">' . icon('back') . e(t('ranking.back')) . '</a>');
?>
<main class="ranking">
  <div class="ranking-head">
    <h1><?= e(t('ranking.title')) ?></h1>
    <p class="lead"><?= e(t('ranking.lead', ['date' => date('d/m')])) ?></p>
    <p class="fine"><?= e(t('ranking.privacy')) ?></p>
    <a class="btn btn-primary btn-xl" href="/register.php"><?= icon('play', 28) ?><?= e(t('ranking.cta')) ?></a>
  </div>
  <?php if ($rows === []) { ?>
    <p class="empty"><?= e(t('attract.rank_empty')) ?></p>
  <?php } else { ?>
    <table class="rank-table">
      <caption class="sr-only"><?= e(t('ranking.title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('ranking.col_pos')) ?></th><th scope="col"><?= e(t('ranking.col_name')) ?></th><th scope="col"><?= e(t('ranking.col_result')) ?></th><th scope="col" class="num"><?= e(t('play.time')) ?></th><th scope="col" class="num"><?= e(t('ranking.col_points')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $i => $row) { ?>
          <tr<?= (int) $row['id'] === $mine ? ' class="is-mine"' : '' ?>>
            <td class="pos"><?= $i + 1 ?>º</td>
            <th scope="row"><?= e($row['name']) ?><?= (int) $row['id'] === $mine ? ' <span class="you">' . e(t('ranking.you')) . '</span>' : '' ?></th>
            <td><?= $row['status'] === 'won' ? icon('check', 20) . e(t('ranking.won')) : e(t('ranking.partial', ['found' => $row['pairs_found'], 'total' => $row['pairs_total']])) ?></td>
            <td class="num"><?= format_clock((int) $row['duration_s']) ?></td>
            <td class="num pts"><?= (int) $row['score'] ?></td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  <?php } ?>
</main>
<?php
kiosk_bottom();
