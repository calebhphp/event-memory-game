<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

require_admin();
$theme = theme();
$client = ai_client();

// Everything the report generator receives is in this array: totals and averages, no names and no e-mails.
$aggregates = Repo::stats(db(), theme_key());
$report = null;
$error = null;

if (is_post()) {
    require_csrf();
    try {
        $report = $client->eventReport($theme['event'], $aggregates);
    } catch (AiRefusal | AiFailure $e) {
        $error = $e->getMessage();
    }
}

admin_top(t('admin.report.title'), 'report');
?>
<p class="sub"><?= e(t('admin.report.sub')) ?></p>

<div class="cols cols-ai">
  <section class="panel form">
    <p class="source <?= $client->isDemo() ? 'source-demo' : 'source-ai' ?>"><?= icon($client->isDemo() ? 'alert' : 'check', 20) ?><span><strong><?= e($client->label()) ?></strong>
      <?= e(t($client->isDemo() ? 'admin.report.demo_note' : 'admin.report.live_note')) ?></span></p>
    <h2><?= e(t('admin.report.sent_title')) ?></h2>
    <pre class="payload" tabindex="0"><?= e(json_encode(['event' => $theme['event']] + $aggregates, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) ?></pre>
    <form method="post"><?= csrf_field() ?><button class="btn"><?= icon('document', 20) ?><?= e(t('admin.report.generate')) ?></button></form>
  </section>

  <section class="panel report" aria-live="polite">
    <h2><?= e(t('admin.report.result_title')) ?></h2>
    <?php if ($error) { ?>
      <p class="flash flash-error" role="alert"><?= icon('alert', 20) ?><span><?= e($error) ?></span></p>
    <?php } elseif ($report === null) { ?>
      <p class="note"><?= e(t('admin.report.empty')) ?></p>
    <?php } else { ?>
      <p class="origin"><?= e(t('admin.report.written_by', ['source' => $client->label()])) ?></p>
      <div class="report-text"><?= nl2br(e($report)) ?></div>
    <?php } ?>
  </section>
</div>
<?php
admin_bottom();
