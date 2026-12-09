<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if ($config['demo'] && isset($_GET['demo'])) {
    $_SESSION['game_id'] = demo_game(db(), theme_key(), 'win');
}

$game = isset($_SESSION['game_id']) ? Repo::game(db(), (int) $_SESSION['game_id']) : null;
if ($game === null) {
    redirect('/index.php');
}
if ($game['status'] === 'playing') {
    redirect('/play.php');
}

$theme = theme();
$won = $game['status'] === 'won';
$state = $game['state'];
$cards = Repo::cardsByIds(db(), $state['matched']);
$rank = Repo::rankOf(db(), $game);
$firstName = explode(' ', Game::maskName($game['player_name']))[0];
$timedOut = !$won && $state['errors'] < $state['max_errors'];
$quiz = Repo::quiz(db(), $game['deck'], ['aprovada']);
$question = $quiz === [] ? null : $quiz[$game['id'] % count($quiz)];

kiosk_top(t($won ? 'result.won_title' : 'result.lost_title'), 'result');
?>
<main class="result <?= $won ? 'is-won' : 'is-lost' ?>">
  <section class="result-main">
    <p class="result-state"><?= icon($won ? 'trophy' : ($timedOut ? 'clock' : 'x'), 36) ?><?= e(t($won ? 'result.won_state' : ($timedOut ? 'result.timeout_state' : 'result.lost_state'))) ?></p>
    <h1><?= e(t($won ? 'result.won_heading' : 'result.lost_heading', ['name' => $firstName])) ?></h1>
    <div class="score">
      <strong id="score"><?= (int) $game['score'] ?></strong><span><?= e(t('result.points')) ?></span>
    </div>
    <dl class="facts">
      <div><dt><?= icon('pairs') ?><?= e(t('play.pairs')) ?></dt><dd><?= (int) $game['pairs_found'] ?> <?= e(t('of')) ?> <?= (int) $game['pairs_total'] ?></dd></div>
      <div><dt><?= icon('clock') ?><?= e(t('play.time')) ?></dt><dd><?= format_clock((int) $game['duration_s']) ?></dd></div>
      <div><dt><?= icon('x') ?><?= e(t('play.errors')) ?></dt><dd><?= (int) $game['errors'] ?> <?= e(t('of')) ?> <?= (int) $state['max_errors'] ?></dd></div>
      <div><dt><?= icon('trophy') ?><?= e(t('result.rank')) ?></dt><dd><?= $rank ?>º</dd></div>
    </dl>
    <div class="actions">
      <a class="btn btn-primary btn-xl" href="/index.php"><?= icon('repeat', 28) ?><?= e(t('result.finish')) ?></a>
      <a class="btn btn-quiet" href="/ranking.php"><?= e(t('attract.rank_link')) ?><?= icon('arrow') ?></a>
    </div>
  </section>

  <aside class="result-side">
    <?php if ($question) {
        $options = json_decode($question['options'], true); ?>
      <section class="quiz" id="quiz" data-answer="<?= (int) $question['answer_index'] ?>" aria-labelledby="quiz-title">
        <h2 id="quiz-title"><?= e(t('result.quiz_title')) ?></h2>
        <p class="quiz-q"><?= e($question['question']) ?></p>
        <div class="quiz-options">
          <?php foreach ($options as $i => $option) { ?>
            <button type="button" class="quiz-option" data-index="<?= $i ?>"><span class="mark mark-ok"><?= icon('check') ?></span><span class="mark mark-no"><?= icon('x') ?></span><span><?= e($option) ?></span></button>
          <?php } ?>
        </div>
        <p class="quiz-feedback" id="quiz-feedback" role="status" data-right="<?= e(t('result.quiz_right')) ?>" data-wrong="<?= e(t('result.quiz_wrong', ['answer' => $options[$question['answer_index']]])) ?>"></p>
      </section>
    <?php } ?>
    <?php if ($cards !== []) { ?>
      <section aria-labelledby="recap-title">
        <h2 id="recap-title"><?= e($theme['rail']) ?></h2>
        <ul class="recap">
          <?php foreach ($state['matched'] as $pairId) { ?>
            <li><?= icon('check', 18) ?><?= e($cards[$pairId]['title']) ?></li>
          <?php } ?>
        </ul>
      </section>
    <?php } ?>
  </aside>
</main>
<?php
kiosk_bottom();
