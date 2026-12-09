<?php

declare(strict_types=1);

// Fills a fresh database with fictional visitors and games, for screenshots and local demos.
// Usage: php bin/demo-data.php   (deletes storage/game.sqlite first)
// Every name and e-mail below is invented; the e-mails use the reserved example.com domain.

require __DIR__ . '/../src/Game.php';
require __DIR__ . '/../src/Repo.php';
require __DIR__ . '/../src/Ai/AiClient.php';
require __DIR__ . '/../src/Ai/CardGenerator.php';
require __DIR__ . '/../src/Ai/DemoClient.php';

date_default_timezone_set(getenv('GAME_TZ') ?: 'America/Sao_Paulo');

function t(string $key, array $vars = []): string
{
    static $strings = null;
    $strings ??= require __DIR__ . '/../lang/pt-BR.php';

    return str_replace(array_map(static fn ($k): string => '{' . $k . '}', array_keys($vars)), array_values($vars), $strings[$key] ?? $key);
}

$path = getenv('GAME_DB') ?: __DIR__ . '/../storage/game.sqlite';
@mkdir(dirname($path), 0775, true);
@unlink($path);
$db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

$names = ['Mariana Souza', 'Rafael Antunes', 'Beatriz Lemos', 'Caio Figueira', 'Larissa Moura', 'Tiago Bessa', 'Priscila Nardi', 'Otávio Reis',
    'Camila Duarte', 'Felipe Garrido', 'Renata Alvim', 'Diego Paranhos', 'Sofia Mattos', 'Bruno Calado', 'Lívia Sampaio', 'Heitor Vasques',
    'Natália Frota', 'Gustavo Peçanha', 'Aline Teles', 'Murilo Zanetti', 'Isadora Pires', 'Vinícius Lobo', 'Paula Queiroga', 'André Salles'];

$random = new \Random\Randomizer(new \Random\Engine\Mt19937(2027));
$now = strtotime("today 17:40"); // a booth afternoon, whatever time the script runs

foreach (['vertice', 'arena'] as $deck) {
    foreach ($names as $i => $name) {
        $email = strtolower(preg_replace('/[^a-z]+/i', '.', iconv('UTF-8', 'ASCII//TRANSLIT', $name))) . '@example.com';
        $playerId = Repo::createPlayer($db, $name, $email, $random->getInt(1, 10) <= 6);
        $start = $now - ($i + 1) * $random->getInt(900, 1100);
        $gameId = Repo::startGame($db, $playerId, $deck, 8, 6, 90, 100 + $i);
        $db->prepare('UPDATE games SET started_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', $start), $gameId]);
        $game = Repo::game($db, $gameId);

        if ($i % 9 === 8) { // some visitors walk away
            Repo::abandon($db, $game);
            continue;
        }

        // Each simulated player has a skill level: the chance of matching on purpose once a card is open.
        $skill = $random->getInt(45, 80);
        $clock = $start;
        $hardest = min(array_keys(array_count_values($game['state']['deck'])));
        while ($game['status'] === 'playing') {
            $state = $game['state'];
            $closed = array_values(array_filter(array_keys($state['deck']), static fn (int $p): bool => !in_array($state['deck'][$p], $state['matched'], true)));
            $first = $closed[$random->getInt(0, count($closed) - 1)];
            $twin = array_values(array_filter($closed, static fn (int $p): bool => $p !== $first && $state['deck'][$p] === $state['deck'][$first]))[0];
            $others = array_values(array_filter($closed, static fn (int $p): bool => $p !== $first && $p !== $twin));
            $chance = $state['deck'][$first] === $hardest ? $skill - 25 : $skill;
            $second = ($others === [] || $random->getInt(1, 100) <= $chance) ? $twin : $others[$random->getInt(0, count($others) - 1)];
            $clock += $random->getInt(2, 4);
            [$game] = Repo::flip($db, $game, $first, $clock);
            $clock += $random->getInt(2, 4);
            [$game] = Repo::flip($db, $game, $second, $clock);
        }
    }

    if ($deck !== "vertice") {
        continue;
    }
    // A few drafts waiting in the review queue, produced by the offline demo client.
    $material = file_get_contents(__DIR__ . '/../database/sample-material.txt');
    $checked = CardGenerator::verify((new DemoClient())->proposeCards($material, 4), $material);
    Repo::saveDrafts($db, $deck, $checked['cards'], array_slice($checked['quiz'], 0, 1), 'demo');
}

echo "Demo data written to $path\n";
