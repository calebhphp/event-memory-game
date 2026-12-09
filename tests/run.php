<?php

declare(strict_types=1);

// Dependency-free test runner: php tests/run.php
require __DIR__ . '/../src/Game.php';
require __DIR__ . '/../src/Repo.php';
require __DIR__ . '/../src/Upload.php';
require __DIR__ . '/../src/Ai/AiClient.php';
require __DIR__ . '/../src/Ai/CardGenerator.php';
require __DIR__ . '/../src/Ai/DemoClient.php';

date_default_timezone_set('America/Sao_Paulo');

function t(string $key, array $vars = []): string
{
    static $strings = null;
    $strings ??= require __DIR__ . '/../lang/pt-BR.php';

    return str_replace(array_map(static fn ($k): string => '{' . $k . '}', array_keys($vars)), array_values($vars), $strings[$key] ?? $key);
}

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? '  ok   ' : '  FAIL ') . $name . PHP_EOL;
    $failures += $ok ? 0 : 1;
}

function freshDb(): PDO
{
    $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

    return $db;
}

/** Positions of each pair in a state, e.g. [pairId => [pos, pos]]. */
function positions(array $state): array
{
    $map = [];
    foreach ($state['deck'] as $pos => $pair) {
        $map[$pair][] = $pos;
    }

    return $map;
}

echo "Shuffle\n";
$ids = [3, 5, 8, 13, 21, 34, 55, 89];
$complete = true;
for ($seed = 1; $seed <= 200; $seed++) {
    $counts = array_count_values(Game::deal($ids, $seed));
    ksort($counts);
    $complete = $complete && $counts === array_fill_keys($ids, 2);
}
check('200 seeded deals each hold exactly two of every pair', $complete);
check('an unseeded deal also holds complete pairs', array_count_values(Game::deal($ids)) == array_fill_keys($ids, 2));
check('the same seed gives the same deal', Game::deal($ids, 42) === Game::deal($ids, 42));
check('different seeds give different deals', Game::deal($ids, 1) !== Game::deal($ids, 2));
check('the deal is not left in sorted order', Game::deal($ids, 7) !== array_merge($ids, $ids));
try {
    Game::newState([1], 3);
    check('a game with a single pair is rejected', false);
} catch (InvalidArgumentException) {
    check('a game with a single pair is rejected', true);
}

echo "Flips and error limit\n";
$state = Game::newState([1, 2, 3], 2, 9);
$at = positions($state);
[$state, $r] = Game::flip($state, $at[1][0]);
check('the first flip only opens a card', $r['outcome'] === 'first' && $state['open'] === [$at[1][0]]);
[$same] = Game::flip($state, $at[1][0]);
check('flipping the same card twice is ignored', $same === $state);
[$state, $r] = Game::flip($state, $at[1][1]);
check('two equal cards are a match and stay found', $r['outcome'] === 'match' && $state['matched'] === [1] && $state['errors'] === 0);
[$again, $r] = Game::flip($state, $at[1][0]);
check('a found card cannot be flipped again', $r['outcome'] === 'ignored' && $again === $state);
[$state] = Game::flip($state, $at[2][0]);
[$state, $r] = Game::flip($state, $at[3][0]);
check('two different cards are a miss and count one error', $r['outcome'] === 'miss' && $state['errors'] === 1 && $state['status'] === 'playing');
check('a miss is recorded against both pairs', $state['misses'] === [2 => 1, 3 => 1]);
[$state, $r] = Game::flip($state, $at[2][1]);
check('the next flip closes the failed attempt first', $r['outcome'] === 'first' && $state['open'] === [$at[2][1]]);
[$state, $r] = Game::flip($state, $at[3][1]);
check('the game is lost when the error limit is reached', $state['errors'] === 2 && $state['status'] === 'lost');
[$after, $r] = Game::flip($state, $at[2][0]);
check('no flip is accepted after the game is lost', $r['outcome'] === 'ignored' && $after === $state);

$state = Game::newState([1, 2], 3, 5);
foreach (positions($state) as $pair) {
    [$state] = Game::flip($state, $pair[0]);
    [$state] = Game::flip($state, $pair[1]);
}
check('finding every pair wins the game', $state['status'] === 'won' && $state['errors'] === 0);
check('matches in a row build a streak', $state['streak'] === 2);
$streak = Game::newState([1, 2, 3], 3, 9);
$at = positions($streak);
foreach ([$at[1][0], $at[1][1], $at[2][0], $at[3][0]] as $pos) {
    [$streak] = Game::flip($streak, $pos);
}
check('a miss resets the streak', $streak['streak'] === 0 && $streak['matched'] === [1]);
check('the streak never changes the score', Game::score(2, 0, 3, 10, true) === 200 + 20 + 75);
check('running out of time loses a game in progress', Game::timeOut(Game::newState([1, 2], 3, 5))['status'] === 'lost');
check('running out of time does not undo a win', Game::timeOut($state)['status'] === 'won');

echo "Scoring\n";
check('a clean win: 8 pairs, 40 s left, no errors of 6 = 1030', Game::score(8, 0, 6, 40, true) === 800 + 80 + 150);
check('each error costs 25 points on a win', Game::score(8, 2, 6, 40, true) === 800 + 80 + 100);
check('a loss keeps only 100 per pair found', Game::score(5, 6, 6, 30, false) === 500);
check('a faster win scores more', Game::score(8, 1, 6, 50, true) > Game::score(8, 1, 6, 20, true));
check('time left never goes negative in the score', Game::score(8, 0, 6, -5, true) === 950);

echo "Name masking\n";
check('full name becomes first name and last initial', Game::maskName('mariana souza lima') === 'Mariana L.');
check('a single name has no initial', Game::maskName('Caio') === 'Caio');
check('accents and extra spaces are handled', Game::maskName("  érica   de  ávila ") === 'Érica Á.');
check('an empty name stays empty', Game::maskName('   ') === '');

$db = freshDb();
$playerId = Repo::createPlayer($db, 'Helena Prado Martins', 'helena@example.com', true);
$gameId = Repo::startGame($db, $playerId, 'aurora', 6, 6, 90, 3);
$game = Repo::game($db, $gameId);
foreach (positions($game['state']) as $pair) {
    [$game] = Repo::flip($db, $game, $pair[0]);
    [$game] = Repo::flip($db, $game, $pair[1]);
}
$board = Repo::leaderboard($db, 'aurora', date('Y-m-d'));
check('the leaderboard shows the masked name only', count($board) === 1 && $board[0]['name'] === 'Helena M.');
check('the leaderboard row carries no e-mail', !array_key_exists('email', $board[0]));
check('a finished game stores its score', $game['status'] === 'won' && $game['score'] >= 600 + 150);
check('the daily leaderboard ignores other days', Repo::leaderboard($db, 'aurora', '2020-01-01') === []);

$late = Repo::game($db, Repo::startGame($db, $playerId, 'aurora', 6, 6, 90, 4));
[$late, $r] = Repo::flip($db, $late, 0, strtotime($late['started_at']) + 200);
check('a flip after the time limit ends the game as lost', $r['outcome'] === 'timeout' && $late['status'] === 'lost');

$stats = Repo::stats($db, 'aurora');
check('stats: 2 plays, 1 win, 50% completion', $stats['plays'] === 2 && $stats['won'] === 1 && $stats['completion_rate'] === 50.0);
check('stats hold no personal data', !str_contains(json_encode($stats), 'Helena') && !str_contains(json_encode($stats), 'example.com'));

echo "Quote check for generated cards\n";
$material = "A caminhada diária de 30 minutos conta para a meta semanal.\nSubir escadas é uma forma simples\n de somar minutos de movimento ao dia.";
$proposal = [
    'cards' => [
        ['title' => 'Caminhada', 'fact' => '30 minutos por dia contam para a meta.', 'quote' => 'A caminhada diária de 30 minutos conta para a meta semanal.'],
        ['title' => 'Escadas', 'fact' => 'Subir escadas soma minutos.', 'quote' => 'Subir escadas é uma forma simples de somar minutos de movimento ao dia.'],
        ['title' => 'Inventada', 'fact' => 'Correr 10 km por dia é o ideal.', 'quote' => 'Correr 10 km por dia é o ideal para o coração.'],
        ['title' => 'Parafraseada', 'fact' => 'Caminhar conta para a meta.', 'quote' => 'A caminhada de 30 minutos por dia conta para a meta semanal.'],
        ['title' => 'Curta demais', 'fact' => 'Citação de uma palavra.', 'quote' => 'minutos'],
        ['title' => '', 'fact' => 'Sem título.', 'quote' => 'A caminhada diária de 30 minutos conta para a meta semanal.'],
    ],
    'quiz' => [
        ['question' => 'Quantos minutos?', 'options' => ['10', '30', '60'], 'answer_index' => 1, 'quote' => 'A caminhada diária de 30 minutos conta para a meta semanal.'],
        ['question' => 'Pergunta sem fonte?', 'options' => ['a', 'b'], 'answer_index' => 0, 'quote' => 'Esta frase não existe no material.'],
        ['question' => 'Índice inválido?', 'options' => ['a', 'b'], 'answer_index' => 5, 'quote' => 'A caminhada diária de 30 minutos conta para a meta semanal.'],
    ],
];
$checked = CardGenerator::verify($proposal, $material);
check('cards with a verbatim quote are kept', array_column($checked['cards'], 'title') === ['Caminhada', 'Escadas']);
check('a quote that spans a line break in the material still matches', $checked['cards'][1]['quote'] === 'Subir escadas é uma forma simples de somar minutos de movimento ao dia.');
check('an invented quote is dropped', !in_array('Inventada', array_column($checked['cards'], 'title'), true));
check('a paraphrased quote is dropped', !in_array('Parafraseada', array_column($checked['cards'], 'title'), true));
check('a one-word quote is dropped', !in_array('Curta demais', array_column($checked['cards'], 'title'), true));
check('quiz questions follow the same rule', count($checked['quiz']) === 1 && $checked['quiz'][0]['question'] === 'Quantos minutos?');
check('the dropped count is reported', $checked['dropped'] === 6);
check('a quote differing only in case is not verbatim', !CardGenerator::quoteIsInMaterial('a caminhada diária de 30 minutos conta para a meta semanal.', $material));

echo "Drafts never reach a game\n";
$db = freshDb();
$before = array_column(Repo::approvedCards($db, 'aurora'), 'id');
Repo::saveDrafts($db, 'aurora', $checked['cards'], $checked['quiz'], 'ia');
$drafts = array_map('intval', array_column(Repo::cards($db, 'aurora', ['rascunho']), 'id'));
check('generated cards are stored as drafts', count($drafts) === 2);
check('generated quiz questions are stored as drafts', count(Repo::quiz($db, 'aurora', ['rascunho'])) === 1 && count(Repo::quiz($db, 'aurora', ['aprovada'])) === 1);
check('drafts are not in the approved list', array_column(Repo::approvedCards($db, 'aurora'), 'id') === $before);
$playerId = Repo::createPlayer($db, 'Teste', 'teste@example.com', false);
$leaked = false;
for ($i = 0; $i < 60; $i++) {
    $state = Repo::game($db, Repo::startGame($db, $playerId, 'aurora', 8, 6, 90))['state'];
    $leaked = $leaked || array_intersect($state['deck'], $drafts) !== [];
}
check('60 dealt games contain no draft card', !$leaked);
$db->exec("UPDATE cards SET status = 'arquivada' WHERE deck = 'aurora' AND status = 'aprovada' AND id > 2");
$state = Repo::game($db, Repo::startGame($db, $playerId, 'aurora', 8, 6, 90))['state'];
check('with only 2 approved pairs the game uses 2, never a draft', count($state['deck']) === 4 && array_intersect($state['deck'], $drafts) === []);
$db->exec("UPDATE cards SET status = 'arquivada' WHERE deck = 'aurora' AND status = 'aprovada'");
check('with no approved pairs no game starts', Repo::startGame($db, $playerId, 'aurora', 8, 6, 90) === null);
$db->prepare("UPDATE cards SET status = 'aprovada' WHERE id IN (?, ?)")->execute($drafts);
$state = Repo::game($db, Repo::startGame($db, $playerId, 'aurora', 8, 6, 90))['state'];
check('after human approval the cards can be dealt', array_values(array_unique($state['deck'])) != [] && array_diff($state['deck'], $drafts) === []);

echo "DemoClient\n";
$sample = file_get_contents(__DIR__ . '/../database/sample-material.txt');
$demo = new DemoClient();
$out = $demo->proposeCards($sample, 4);
check('it says it is a demo, not AI', $demo->isDemo() && str_contains(mb_strtolower($demo->label()), 'sem ia'));
check('it is deterministic', $out === $demo->proposeCards($sample, 4));
check('it proposes the requested number of cards', count($out['cards']) === 4);
check('it proposes 3 quiz questions', count($out['quiz']) === 3);
check('every demo proposal survives the quote check', CardGenerator::verify($out, $sample)['dropped'] === 0);
check('titles are short', max(array_map(static fn (array $c): int => mb_strlen($c['title']), $out['cards'])) <= 40);
check('the first card comes from the first sentence', $out['cards'][0]['title'] === 'Protetor solar');
check('each quiz answer points at an existing option', array_filter($out['quiz'], static fn (array $q): bool => !isset($q['options'][$q['answer_index']])) === []);
check('too little material gives no cards instead of filler', $demo->proposeCards('Texto curto.', 4)['cards'] === []);
$report = $demo->eventReport('Evento Teste', Repo::stats(freshDb(), 'aurora'));
check('the demo report is built from the aggregates', str_contains($report, 'Evento Teste') && str_contains($report, '0 partidas'));

echo "Uploads\n";
check('a plain SVG is accepted', Upload::isSafeSvg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4"/></svg>'));
check('an SVG with a script is rejected', !Upload::isSafeSvg('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'));
check('an SVG with an event handler is rejected', !Upload::isSafeSvg('<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'));
check('an SVG with an outside link is rejected', !Upload::isSafeSvg('<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"><image xlink:href="https://example.com/x.png"/></svg>'));
check('an SVG with an entity declaration is rejected', !Upload::isSafeSvg('<!DOCTYPE svg [<!ENTITY x "y">]><svg xmlns="http://www.w3.org/2000/svg"/>'));
check('every bundled card image passes the same check', array_filter(glob(__DIR__ . '/../public/art/*.svg'), static fn (string $f): bool => !Upload::isSafeSvg(file_get_contents($f))) === []);
try {
    Upload::validate('<?php echo 1;');
    check('a PHP file is rejected', false);
} catch (InvalidArgumentException) {
    check('a PHP file is rejected', true);
}
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
check('a small PNG is accepted', Upload::validate($png) === 'png');

echo $failures ? "\n$failures test(s) failed\n" : "\nAll tests passed\n";
exit($failures ? 1 : 0);
