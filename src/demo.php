<?php

declare(strict_types=1);

/**
 * Builds a fixed game state for screenshots (GAME_DEMO=1 only): "mid" stops
 * mid-game with pairs found, errors made and one card open; "win" plays to the end.
 * It goes through the same Repo::flip() path as a real visitor.
 */
function demo_game(PDO $db, string $deck, string $mode): ?int
{
    $elapsed = $mode === 'win' ? 49 : 34;
    $playerId = Repo::createPlayer($db, 'Helena Prado', 'helena.prado@example.com', false);
    $gameId = Repo::startGame($db, $playerId, $deck, Game::GRIDS[setting('grid')], (int) setting('max_errors'), (int) setting('time_limit'), 11);
    if ($gameId === null) {
        return null;
    }
    $db->prepare('UPDATE games SET started_at = ? WHERE id = ?')->execute([date('Y-m-d H:i:s', time() - $elapsed), $gameId]);
    $game = Repo::game($db, $gameId);

    $positions = [];
    foreach ($game['state']['deck'] as $pos => $pair) {
        $positions[$pair][] = $pos;
    }
    $pairs = array_keys($positions);
    $flip = static function (int $pos) use ($db, &$game): void {
        [$game] = Repo::flip($db, $game, $pos);
    };

    // Two failed attempts, then matches.
    $flip($positions[$pairs[0]][0]);
    $flip($positions[$pairs[1]][0]);
    $flip($positions[$pairs[2]][1]);
    $flip($positions[$pairs[3]][0]);
    foreach (array_slice($pairs, 0, $mode === 'win' ? count($pairs) : 3) as $pair) {
        $flip($positions[$pair][0]);
        $flip($positions[$pair][1]);
    }
    if ($mode !== 'win') {
        $flip($positions[$pairs[4]][1]);
    }

    return $gameId;
}
