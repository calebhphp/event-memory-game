<?php

declare(strict_types=1);

/** Database access. Every query is a prepared statement. */
final class Repo
{
    /** Seconds of grace for the clock, so a flip sent at 0:00 still counts. */
    private const CLOCK_GRACE = 2;

    // ---- cards ---------------------------------------------------------

    /** Cards allowed in a game: approved ones only. Drafts and archived cards never leave the admin. */
    public static function approvedCards(PDO $db, string $deck): array
    {
        $stmt = $db->prepare("SELECT * FROM cards WHERE deck = ? AND status = 'aprovada' ORDER BY id");
        $stmt->execute([$deck]);

        return $stmt->fetchAll();
    }

    public static function cardsByIds(PDO $db, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $stmt = $db->prepare('SELECT * FROM cards WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
        $stmt->execute(array_values($ids));

        return array_column($stmt->fetchAll(), null, 'id');
    }

    public static function cards(PDO $db, string $deck, array $statuses): array
    {
        $stmt = $db->prepare('SELECT * FROM cards WHERE deck = ? AND status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ') ORDER BY id DESC');
        $stmt->execute([$deck, ...$statuses]);

        return $stmt->fetchAll();
    }

    public static function quiz(PDO $db, string $deck, array $statuses): array
    {
        $stmt = $db->prepare('SELECT * FROM quiz_questions WHERE deck = ? AND status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ') ORDER BY id DESC');
        $stmt->execute([$deck, ...$statuses]);

        return $stmt->fetchAll();
    }

    /** Store generator output as drafts. Nothing here is playable until a person approves it. */
    public static function saveDrafts(PDO $db, string $deck, array $cards, array $quiz, string $origin): void
    {
        $card = $db->prepare("INSERT INTO cards (deck, title, fact, status, origin, source_quote, created_at) VALUES (?, ?, ?, 'rascunho', ?, ?, ?)");
        foreach ($cards as $c) {
            $card->execute([$deck, $c['title'], $c['fact'], $origin, $c['quote'], date('Y-m-d H:i:s')]);
        }
        $question = $db->prepare("INSERT INTO quiz_questions (deck, question, options, answer_index, status, origin, source_quote, created_at) VALUES (?, ?, ?, ?, 'rascunho', ?, ?, ?)");
        foreach ($quiz as $q) {
            $question->execute([$deck, $q['question'], json_encode($q['options'], JSON_UNESCAPED_UNICODE), $q['answer_index'], $origin, $q['quote'], date('Y-m-d H:i:s')]);
        }
    }

    // ---- players and games ---------------------------------------------

    public static function createPlayer(PDO $db, string $name, string $email, bool $marketing): int
    {
        $db->prepare('INSERT INTO players (name, email, consent_privacy, consent_marketing, created_at) VALUES (?, ?, 1, ?, ?)')
            ->execute([$name, $email, (int) $marketing, date('Y-m-d H:i:s')]);

        return (int) $db->lastInsertId();
    }

    /** Deals a new game from approved cards. Returns null when the deck has fewer than two approved pairs. */
    public static function startGame(PDO $db, int $playerId, string $deck, int $pairs, int $maxErrors, int $timeLimit, ?int $seed = null): ?int
    {
        $ids = array_map('intval', array_column(self::approvedCards($db, $deck), 'id'));
        if (count($ids) < 2) {
            return null;
        }
        if ($seed === null) {
            shuffle($ids);
        }
        $ids = array_slice($ids, 0, $pairs);
        $state = Game::newState($ids, $maxErrors, $seed);

        $db->prepare("INSERT INTO games (player_id, deck, state, time_limit, pairs_total, started_at) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$playerId, $deck, json_encode($state), $timeLimit, count($ids), date('Y-m-d H:i:s')]);
        $gameId = (int) $db->lastInsertId();
        $db->prepare('UPDATE cards SET dealt = dealt + 1 WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')')->execute($ids);

        return $gameId;
    }

    public static function game(PDO $db, int $id): ?array
    {
        $stmt = $db->prepare('SELECT g.*, p.name AS player_name FROM games g JOIN players p ON p.id = g.player_id WHERE g.id = ?');
        $stmt->execute([$id]);
        $game = $stmt->fetch();
        if (!$game) {
            return null;
        }
        $game['state'] = json_decode($game['state'], true);

        return $game;
    }

    public static function secondsLeft(array $game, ?int $now = null): int
    {
        return max(0, (int) $game['time_limit'] - (($now ?? time()) - strtotime($game['started_at'])));
    }

    /** Applies one flip, enforcing the clock, and saves the game. Returns [game, result]. */
    public static function flip(PDO $db, array $game, int $pos, ?int $now = null): array
    {
        $now ??= time();
        $elapsed = $now - strtotime($game['started_at']);
        if ($game['status'] === 'playing' && $elapsed > (int) $game['time_limit'] + self::CLOCK_GRACE) {
            return [self::save($db, $game, Game::timeOut($game['state']), $now), ['outcome' => 'timeout']];
        }
        [$state, $result] = Game::flip($game['state'], $pos);
        if ($result['outcome'] === 'miss') {
            $miss = $db->prepare('UPDATE cards SET misses = misses + 1 WHERE id = ?');
            foreach ($result['positions'] as $position) {
                $miss->execute([$state['deck'][$position]]);
            }
        }

        return [self::save($db, $game, $state, $now), $result];
    }

    public static function timeOut(PDO $db, array $game, ?int $now = null): array
    {
        $now ??= time();
        if ($game['status'] !== 'playing' || $now - strtotime($game['started_at']) < (int) $game['time_limit'] - self::CLOCK_GRACE) {
            return $game;
        }

        return self::save($db, $game, Game::timeOut($game['state']), $now);
    }

    public static function abandon(PDO $db, array $game): void
    {
        if ($game['status'] === 'playing') {
            $db->prepare("UPDATE games SET status = 'abandoned', finished_at = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $game['id']]);
        }
    }

    private static function save(PDO $db, array $game, array $state, int $now): array
    {
        $finished = $state['status'] !== 'playing';
        $duration = min((int) $game['time_limit'], max(0, $now - strtotime($game['started_at'])));
        $found = count($state['matched']);
        $score = $finished
            ? Game::score($found, $state['errors'], $state['max_errors'], (int) $game['time_limit'] - $duration, $state['status'] === 'won')
            : 0;

        $db->prepare('UPDATE games SET state = ?, status = ?, pairs_found = ?, errors = ?, score = ?, duration_s = ?, finished_at = ? WHERE id = ?')
            ->execute([json_encode($state), $state['status'], $found, $state['errors'], $score, $finished ? $duration : null, $finished ? date('Y-m-d H:i:s', $now) : null, $game['id']]);

        return array_merge($game, [
            'state' => $state, 'status' => $state['status'], 'pairs_found' => $found,
            'errors' => $state['errors'], 'score' => $score, 'duration_s' => $finished ? $duration : null,
        ]);
    }

    /** Finished games of one day, best first. Names are masked here so no caller can leak a full name. */
    public static function leaderboard(PDO $db, string $deck, string $date, int $limit = 10): array
    {
        $stmt = $db->prepare("SELECT g.id, p.name, g.score, g.duration_s, g.status, g.pairs_found, g.pairs_total
            FROM games g JOIN players p ON p.id = g.player_id
            WHERE g.deck = ? AND g.status IN ('won', 'lost') AND date(g.finished_at) = ?
            ORDER BY g.score DESC, g.duration_s ASC, g.id ASC LIMIT ?");
        $stmt->execute([$deck, $date, $limit]);

        return array_map(static function (array $row): array {
            $row['name'] = Game::maskName($row['name']);

            return $row;
        }, $stmt->fetchAll());
    }

    public static function rankOf(PDO $db, array $game): int
    {
        $stmt = $db->prepare("SELECT COUNT(*) FROM games WHERE deck = ? AND status IN ('won', 'lost') AND date(finished_at) = date(?)
            AND (score > ? OR (score = ? AND duration_s < ?))");
        $stmt->execute([$game['deck'], $game['finished_at'] ?? date('Y-m-d'), $game['score'], $game['score'], $game['duration_s']]);

        return (int) $stmt->fetchColumn() + 1;
    }

    // ---- numbers -------------------------------------------------------

    /**
     * Aggregates for the admin panel and the post-event report.
     * Counts and averages only: no name, no e-mail, no row-level data.
     */
    public static function stats(PDO $db, string $deck): array
    {
        $stmt = $db->prepare("SELECT
                COUNT(*) AS started,
                COALESCE(SUM(status = 'won'), 0) AS won,
                COALESCE(SUM(status = 'lost'), 0) AS lost,
                COALESCE(SUM(status = 'abandoned'), 0) AS abandoned,
                COALESCE(SUM(status = 'playing'), 0) AS playing,
                AVG(CASE WHEN status = 'won' THEN duration_s END) AS avg_win_seconds,
                AVG(CASE WHEN status IN ('won', 'lost') THEN errors END) AS avg_errors,
                MAX(score) AS best_score
            FROM games WHERE deck = ?");
        $stmt->execute([$deck]);
        $games = $stmt->fetch();
        $ended = (int) $games['won'] + (int) $games['lost'] + (int) $games['abandoned'];

        $stmt = $db->prepare("SELECT title, dealt, misses FROM cards WHERE deck = ? AND status = 'aprovada' AND dealt > 0 ORDER BY misses * 1.0 / dealt DESC, title");
        $stmt->execute([$deck]);
        $pairs = array_map(static fn (array $p): array => [
            'title' => $p['title'], 'dealt' => (int) $p['dealt'], 'misses' => (int) $p['misses'],
            'misses_per_game' => round($p['misses'] / $p['dealt'], 2),
        ], $stmt->fetchAll());

        $stmt = $db->prepare("SELECT strftime('%H', started_at) AS hour, COUNT(*) AS plays FROM games WHERE deck = ? AND date(started_at) = ? GROUP BY hour ORDER BY hour");
        $stmt->execute([$deck, date('Y-m-d')]);
        $byHour = array_map('intval', array_column($stmt->fetchAll(), 'plays', 'hour'));

        $stmt = $db->prepare('SELECT COUNT(DISTINCT p.id) AS signups, COUNT(DISTINCT CASE WHEN p.consent_marketing = 1 THEN p.id END) AS opted_in
            FROM players p JOIN games g ON g.player_id = p.id WHERE g.deck = ?');
        $stmt->execute([$deck]);
        $people = $stmt->fetch();

        return [
            'plays'           => (int) $games['started'],
            'playing_now'     => (int) $games['playing'],
            'won'             => (int) $games['won'],
            'lost'            => (int) $games['lost'],
            'abandoned'       => (int) $games['abandoned'],
            'completion_rate' => $ended > 0 ? round($games['won'] / $ended * 100, 1) : null,
            'avg_win_seconds' => $games['avg_win_seconds'] !== null ? (int) round((float) $games['avg_win_seconds']) : null,
            'avg_errors'      => $games['avg_errors'] !== null ? round((float) $games['avg_errors'], 1) : null,
            'best_score'      => $games['best_score'] !== null ? (int) $games['best_score'] : null,
            'hardest_pair'    => ($pairs !== [] && $pairs[0]['misses'] > 0) ? $pairs[0] : null,
            'pairs'           => $pairs,
            'plays_by_hour'   => $byHour,
            'signups'         => (int) $people['signups'],
            'opted_in'        => (int) $people['opted_in'],
        ];
    }

    /** Sign-ups that agreed to be contacted. The only personal data that ever leaves the kiosk. */
    public static function optedIn(PDO $db): array
    {
        return $db->query('SELECT name, email, created_at FROM players WHERE consent_marketing = 1 ORDER BY created_at')->fetchAll();
    }
}
