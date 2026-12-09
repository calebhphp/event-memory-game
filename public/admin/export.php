<?php

declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

require_admin();
if (!is_post()) {
    redirect('/admin/index.php');
}
require_csrf();

// Only people who ticked the optional contact box are exported.
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="cadastros-com-consentimento-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM, so Excel reads the accents
fputcsv($out, ['nome', 'email', 'cadastro_em', 'consentimento_contato'], ';', '"', '');
foreach (Repo::optedIn(db()) as $row) {
    // A leading =, +, - or @ would run as a formula in a spreadsheet.
    $safe = array_map(static fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, [$row['name'], $row['email'], $row['created_at'], 'sim']);
    fputcsv($out, $safe, ';', '"', '');
}
