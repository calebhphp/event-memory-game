<?php

declare(strict_types=1);

/**
 * Rules of the memory game. Pure functions over a plain array state, so the
 * server owns the deck: the browser only learns a card when it is flipped.
 */
final class Game
{
    public const GRIDS = ['3x4' => 6, '4x4' => 8];

    /** Two copies of every pair id, shuffled. A seed makes the deal reproducible. */
    public static function deal(array $pairIds, ?int $seed = null): array
    {
        $deck = array_merge(array_values($pairIds), array_values($pairIds));
        $engine = $seed === null ? new \Random\Engine\Secure() : new \Random\Engine\Mt19937($seed);

        return (new \Random\Randomizer($engine))->shuffleArray($deck);
    }

    public static function newState(array $pairIds, int $maxErrors, ?int $seed = null): array
    {
        if (count($pairIds) < 2 || count(array_unique($pairIds)) !== count($pairIds)) {
            throw new InvalidArgumentException('A game needs at least two distinct pairs.');
        }

        return [
            'deck'       => self::deal($pairIds, $seed),
            'open'       => [],      // positions face up and not matched yet
            'mismatch'   => false,   // true while the two open cards are a failed attempt
            'matched'    => [],      // pair ids, in the order they were found
            'errors'     => 0,
            'streak'     => 0,       // matches in a row; display only, the score ignores it
            'max_errors' => max(1, $maxErrors),
            'misses'     => [],      // pair id => times it was part of a failed attempt
            'status'     => 'playing',
        ];
    }

    /**
     * Flip the card at $pos.
     *
     * @return array{0: array, 1: array{outcome: string, pair?: int, positions?: int[]}}
     *         outcome is first, match, miss or ignored.
     */
    public static function flip(array $state, int $pos): array
    {
        if ($state['status'] !== 'playing' || !isset($state['deck'][$pos])) {
            return [$state, ['outcome' => 'ignored']];
        }
        if ($state['mismatch']) {
            $state['open'] = [];
            $state['mismatch'] = false;
        }
        $pair = $state['deck'][$pos];
        if (in_array($pair, $state['matched'], true) || in_array($pos, $state['open'], true)) {
            return [$state, ['outcome' => 'ignored']];
        }

        $state['open'][] = $pos;
        if (count($state['open']) === 1) {
            return [$state, ['outcome' => 'first', 'pair' => $pair]];
        }

        $positions = $state['open'];
        $first = $state['deck'][$positions[0]];
        if ($first === $pair) {
            $state['matched'][] = $pair;
            $state['streak'] = ($state['streak'] ?? 0) + 1;
            $state['open'] = [];
            if (count($state['matched']) * 2 === count($state['deck'])) {
                $state['status'] = 'won';
            }

            return [$state, ['outcome' => 'match', 'pair' => $pair, 'positions' => $positions]];
        }

        $state['mismatch'] = true;
        $state['errors']++;
        $state['streak'] = 0;
        foreach ([$first, $pair] as $missed) {
            $state['misses'][$missed] = ($state['misses'][$missed] ?? 0) + 1;
        }
        if ($state['errors'] >= $state['max_errors']) {
            $state['status'] = 'lost';
        }

        return [$state, ['outcome' => 'miss', 'pair' => $pair, 'positions' => $positions]];
    }

    public static function timeOut(array $state): array
    {
        if ($state['status'] === 'playing') {
            $state['status'] = 'lost';
        }

        return $state;
    }

    /**
     * 100 points per pair found. A win adds 2 points per second left on the
     * clock and 25 per error not used. A loss keeps only the pair points.
     */
    public static function score(int $pairsFound, int $errors, int $maxErrors, int $secondsLeft, bool $won): int
    {
        $score = $pairsFound * 100;
        if ($won) {
            $score += max(0, $secondsLeft) * 2 + max(0, $maxErrors - $errors) * 25;
        }

        return $score;
    }

    /** "mariana souza lima" becomes "Mariana L.": first name plus the initial of the last name. */
    public static function maskName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($parts === []) {
            return '';
        }
        $first = mb_convert_case($parts[0], MB_CASE_TITLE, 'UTF-8');
        if (count($parts) === 1) {
            return $first;
        }

        return $first . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1, 'UTF-8'), 'UTF-8') . '.';
    }
}
