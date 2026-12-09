<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

require_admin();
$deck = theme_key();

if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);

    if (isset($_POST['set_status'])) {
        // The only way a card becomes playable: a person pressing "Aprovar".
        $status = (string) $_POST['set_status'];
        if (in_array($status, ['aprovada', 'arquivada', 'rascunho'], true)) {
            db()->prepare('UPDATE cards SET status = ? WHERE id = ? AND deck = ?')->execute([$status, $id, $deck]);
            flash(t('admin.cards.status_changed', ['status' => t('status.' . $status)]));
        }
        redirect('/admin/cards.php');
    }

    $title = CardGenerator::normalize((string) ($_POST['title'] ?? ''));
    $fact = CardGenerator::normalize((string) ($_POST['fact'] ?? ''));
    if ($title === '' || mb_strlen($title) > 40 || $fact === '' || mb_strlen($fact) > 140) {
        flash(t('admin.cards.invalid'), 'error');
        redirect('/admin/cards.php' . ($id ? '?edit=' . $id : ''));
    }

    $image = null;
    if (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $image = Upload::store($_FILES['image'], $config['upload_dir']);
        } catch (InvalidArgumentException $e) {
            flash(t($e->getMessage()), 'error');
            redirect('/admin/cards.php' . ($id ? '?edit=' . $id : ''));
        }
    }

    if ($id > 0) {
        db()->prepare('UPDATE cards SET title = ?, fact = ?, image = COALESCE(?, image) WHERE id = ? AND deck = ?')->execute([$title, $fact, $image, $id, $deck]);
        flash(t('admin.cards.saved'));
    } else {
        db()->prepare("INSERT INTO cards (deck, title, fact, image, status, origin, created_at) VALUES (?, ?, ?, ?, 'rascunho', 'manual', ?)")->execute([$deck, $title, $fact, $image, now()]);
        flash(t('admin.cards.created'));
    }
    redirect('/admin/cards.php');
}

$cards = Repo::cards(db(), $deck, ['aprovada', 'rascunho', 'arquivada']);
$editing = null;
foreach ($cards as $card) {
    if ((int) $card['id'] === (int) ($_GET['edit'] ?? 0)) {
        $editing = $card;
    }
}
$approved = count(array_filter($cards, static fn (array $c): bool => $c['status'] === 'aprovada'));
$needed = Game::GRIDS[setting('grid')];

admin_top(t('admin.nav.cards'), 'cards');
?>
<p class="sub"><?= e(t('admin.cards.sub', ['approved' => $approved, 'needed' => $needed, 'grid' => setting('grid')])) ?>
  <?php if ($approved < $needed) { ?><strong class="warn"><?= icon('alert', 18) ?><?= e(t('admin.cards.too_few')) ?></strong><?php } ?></p>

<div class="cols cols-wide">
  <section class="panel">
    <table class="list">
      <thead><tr><th scope="col"><?= e(t('admin.cards.pair')) ?></th><th scope="col"><?= e(t('admin.cards.status')) ?></th><th scope="col"><span class="sr-only"><?= e(t('admin.cards.actions')) ?></span></th></tr></thead>
      <tbody>
        <?php foreach ($cards as $card) {
            $url = card_image_url($card['image']); ?>
          <tr>
            <td><div class="pair"><?= $url ? '<img src="' . e($url) . '" alt="" width="48" height="48">' : '<span class="thumb" aria-hidden="true">' . e(mb_strtoupper(mb_substr($card['title'], 0, 1))) . '</span>' ?>
              <div><strong><?= e($card['title']) ?></strong><span><?= e($card['fact']) ?></span></div></div></td>
            <td><?= status_chip($card['status']) ?><?= $card['origin'] !== 'manual' ? '<span class="origin">' . e(t('origin.' . $card['origin'])) . '</span>' : '' ?></td>
            <td class="row-actions">
              <a class="btn btn-small btn-ghost" href="/admin/cards.php?edit=<?= (int) $card['id'] ?>"><?= e(t('admin.edit')) ?></a>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $card['id'] ?>">
                <?php if ($card['status'] === 'aprovada') { ?>
                  <button class="btn btn-small btn-ghost" name="set_status" value="arquivada"><?= e(t('admin.archive')) ?></button>
                <?php } else { ?>
                  <button class="btn btn-small" name="set_status" value="aprovada"><?= e(t('admin.approve')) ?></button>
                <?php } ?>
              </form>
            </td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
  </section>

  <form method="post" enctype="multipart/form-data" class="panel form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
    <h2><?= e(t($editing ? 'admin.cards.edit_title' : 'admin.cards.new_title')) ?></h2>
    <div class="field">
      <label for="title"><?= e(t('admin.cards.title_field')) ?></label>
      <input id="title" name="title" maxlength="40" required value="<?= e($editing['title'] ?? '') ?>">
    </div>
    <div class="field">
      <label for="fact"><?= e(t('admin.cards.fact_field')) ?></label>
      <textarea id="fact" name="fact" maxlength="140" rows="3" required><?= e($editing['fact'] ?? '') ?></textarea>
      <p class="note"><?= e(t('admin.cards.fact_note')) ?></p>
    </div>
    <div class="field">
      <label for="image"><?= e(t('admin.cards.image_field')) ?></label>
      <input id="image" name="image" type="file" accept=".svg,.png,image/svg+xml,image/png">
      <p class="note"><?= e(t('admin.cards.image_note')) ?></p>
    </div>
    <?php if (!empty($editing['source_quote'])) { ?>
      <blockquote class="quote"><span><?= e(t('admin.ai.source')) ?></span><?= e($editing['source_quote']) ?></blockquote>
    <?php } ?>
    <button class="btn"><?= e(t('admin.save')) ?></button>
    <?php if ($editing) { ?><a class="btn btn-ghost" href="/admin/cards.php"><?= e(t('admin.cancel')) ?></a><?php } else { ?>
      <p class="note"><?= e(t('admin.cards.new_note')) ?></p><?php } ?>
  </form>
</div>
<?php
admin_bottom();
