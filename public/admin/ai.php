<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

require_admin();
$deck = theme_key();
$client = ai_client();

if (is_post()) {
    require_csrf();

    if (isset($_POST['generate'])) {
        $material = trim((string) ($_POST['material'] ?? ''));
        $pairs = max(2, min(12, (int) ($_POST['pairs'] ?? 8)));
        if (mb_strlen($material) < 80 || mb_strlen($material) > CardGenerator::MAX_MATERIAL) {
            flash(t('admin.ai.material_invalid', ['max' => CardGenerator::MAX_MATERIAL]), 'error');
            redirect('/admin/ai.php');
        }
        try {
            // The model's answer is untrusted until every quote is found word for word in the material.
            $checked = CardGenerator::verify($client->proposeCards($material, $pairs), $material);
            Repo::saveDrafts(db(), $deck, $checked['cards'], $checked['quiz'], $client->isDemo() ? 'demo' : 'ia');
            flash(t('admin.ai.generated', ['cards' => count($checked['cards']), 'quiz' => count($checked['quiz']), 'dropped' => $checked['dropped'], 'source' => $client->label()]));
        } catch (AiRefusal | AiFailure $e) {
            // Refusal or API error: show why and keep nothing.
            flash($e->getMessage(), 'error');
        }
        redirect('/admin/ai.php');
    }

    // Review actions. Approval is always one person pressing one button for one item.
    $table = ($_POST['kind'] ?? '') === 'quiz' ? 'quiz_questions' : 'cards';
    $id = (int) ($_POST['id'] ?? 0);
    if (isset($_POST['approve'])) {
        db()->prepare("UPDATE $table SET status = 'aprovada' WHERE id = ? AND deck = ? AND status = 'rascunho'")->execute([$id, $deck]);
        flash(t('admin.ai.approved'));
    } elseif (isset($_POST['discard'])) {
        db()->prepare("DELETE FROM $table WHERE id = ? AND deck = ? AND status = 'rascunho'")->execute([$id, $deck]);
        flash(t('admin.ai.discarded'));
    }
    redirect('/admin/ai.php');
}

$material = isset($_GET['exemplo']) ? trim((string) file_get_contents(__DIR__ . '/../../database/sample-material.txt')) : '';
$drafts = Repo::cards(db(), $deck, ['rascunho']);
$quizDrafts = Repo::quiz(db(), $deck, ['rascunho']);
$review = static fn (string $kind, int $id, bool $edit): string => '<div class="row-actions">'
    . ($edit ? '<a class="btn btn-small btn-ghost" href="/admin/cards.php?edit=' . $id . '">' . e(t('admin.edit')) . '</a>' : '')
    . '<form method="post">' . csrf_field() . '<input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="id" value="' . $id . '">'
    . '<button class="btn btn-small btn-ghost" name="discard" value="1">' . e(t('admin.discard')) . '</button>'
    . '<button class="btn btn-small" name="approve" value="1">' . icon('check', 16) . e(t('admin.approve')) . '</button></form></div>';

admin_top(t('admin.ai.title'), 'ai');
?>
<p class="sub"><?= e(t('admin.ai.sub')) ?></p>

<div class="cols cols-ai">
  <form method="post" class="panel form">
    <?= csrf_field() ?>
    <p class="source <?= $client->isDemo() ? 'source-demo' : 'source-ai' ?>"><?= icon($client->isDemo() ? 'alert' : 'check', 20) ?><span><strong><?= e($client->label()) ?></strong>
      <?= e(t($client->isDemo() ? 'admin.ai.demo_note' : 'admin.ai.live_note')) ?></span></p>
    <div class="field">
      <label for="material"><?= e(t('admin.ai.material')) ?></label>
      <textarea id="material" name="material" rows="13" required maxlength="<?= CardGenerator::MAX_MATERIAL ?>"><?= e($material) ?></textarea>
      <p class="note"><?= e(t('admin.ai.material_note')) ?> <a href="/admin/ai.php?exemplo=1"><?= e(t('admin.ai.use_sample')) ?></a></p>
    </div>
    <div class="field field-inline">
      <label for="pairs"><?= e(t('admin.ai.pairs')) ?></label>
      <input id="pairs" name="pairs" type="number" min="2" max="12" value="6" required>
    </div>
    <button class="btn" name="generate" value="1"><?= e(t('admin.ai.generate')) ?></button>
    <ul class="rules-list">
      <li><?= icon('quote', 18) ?><span><?= e(t('admin.ai.rule_quote')) ?></span></li>
      <li><?= icon('pencil', 18) ?><span><?= e(t('admin.ai.rule_draft')) ?></span></li>
      <li><?= icon('lock', 18) ?><span><?= e(t('admin.ai.rule_data')) ?></span></li>
    </ul>
  </form>

  <section class="queue" aria-labelledby="queue-title">
    <h2 id="queue-title"><?= e(t('admin.ai.queue', ['n' => count($drafts) + count($quizDrafts)])) ?></h2>
    <?php if ($drafts === [] && $quizDrafts === []) { ?>
      <p class="panel note"><?= e(t('admin.ai.queue_empty')) ?></p>
    <?php } ?>
    <?php foreach ($drafts as $card) { ?>
      <article class="panel draft">
        <header><?= status_chip('rascunho') ?><span class="origin"><?= e(t('origin.' . $card['origin'])) ?></span><span class="kind"><?= e(t('admin.ai.kind_card')) ?></span></header>
        <h3><?= e($card['title']) ?></h3>
        <p><?= e($card['fact']) ?></p>
        <?php if ($card['source_quote']) { ?><blockquote class="quote"><span><?= e(t('admin.ai.source')) ?></span><?= e($card['source_quote']) ?></blockquote><?php } ?>
        <?= $review('card', (int) $card['id'], true) ?>
      </article>
    <?php } ?>
    <?php foreach ($quizDrafts as $q) {
        $options = json_decode($q['options'], true); ?>
      <article class="panel draft">
        <header><?= status_chip('rascunho') ?><span class="origin"><?= e(t('origin.' . $q['origin'])) ?></span><span class="kind"><?= e(t('admin.ai.kind_quiz')) ?></span></header>
        <h3><?= e($q['question']) ?></h3>
        <ol class="options">
          <?php foreach ($options as $i => $option) { ?>
            <li<?= $i === (int) $q['answer_index'] ? ' class="is-answer"' : '' ?>><?= e($option) ?><?= $i === (int) $q['answer_index'] ? ' <span>' . icon('check', 16) . e(t('admin.ai.right_answer')) . '</span>' : '' ?></li>
          <?php } ?>
        </ol>
        <?php if ($q['source_quote']) { ?><blockquote class="quote"><span><?= e(t('admin.ai.source')) ?></span><?= e($q['source_quote']) ?></blockquote><?php } ?>
        <?= $review('quiz', (int) $q['id'], false) ?>
      </article>
    <?php } ?>
  </section>
</div>
<?php
admin_bottom();
