<?php

declare(strict_types=1);

/**
 * Offline stand-in used when the SDK or the API key is missing. No model is involved:
 * it cuts the pasted text into sentences with fixed rules, so the same input always
 * gives the same output. The admin labels everything it produces as demo output.
 */
final class DemoClient implements AiClient
{
    private const CONNECTORS = ['a', 'o', 'as', 'os', 'e'];
    private const BREAKERS = ['para', 'como', 'pelo', 'pela', 'sobre', 'entre', 'durante', 'sempre', 'onde', 'quando'];

    public function label(): string
    {
        return t('ai.demo_label');
    }

    public function isDemo(): bool
    {
        return true;
    }

    public function proposeCards(string $material, int $pairs): array
    {
        $sentences = self::sentences($material);
        $cards = [];
        foreach (array_slice($sentences, 0, $pairs) as $sentence) {
            $cards[] = ['title' => self::title($sentence), 'fact' => self::shorten($sentence, 110), 'quote' => $sentence];
        }

        $quiz = [];
        $count = count($sentences);
        for ($i = 0; $i < min(3, $count) && $count >= 3; $i++) {
            $answer = self::longestWord($sentences[$i]);
            $options = array_values(array_unique([
                $answer,
                self::longestWord($sentences[($i + 1) % $count]),
                self::longestWord($sentences[($i + 2) % $count]),
            ]));
            if (count($options) < 3) {
                continue;
            }
            sort($options, SORT_STRING);
            $blanked = preg_replace('/' . preg_quote($answer, '/') . '/iu', '_____', $sentences[$i], 1);
            $quiz[] = [
                'question'     => t('ai.demo_question', ['sentence' => $blanked]),
                'options'      => $options,
                'answer_index' => (int) array_search($answer, $options, true),
                'quote'        => $sentences[$i],
            ];
        }

        return ['cards' => $cards, 'quiz' => $quiz];
    }

    public function eventReport(string $eventName, array $a): string
    {
        $lines = [
            t('report.demo.intro', ['event' => $eventName, 'plays' => $a['plays'], 'signups' => $a['signups']]),
            t('report.demo.completion', [
                'rate' => $a['completion_rate'] === null ? '0' : str_replace('.', ',', (string) $a['completion_rate']),
                'won' => $a['won'], 'lost' => $a['lost'], 'abandoned' => $a['abandoned'],
            ]),
        ];
        if ($a['avg_win_seconds'] !== null) {
            $lines[] = t('report.demo.time', ['seconds' => $a['avg_win_seconds']]);
        }
        if ($a['hardest_pair'] !== null) {
            $lines[] = t('report.demo.hardest', [
                'title' => $a['hardest_pair']['title'],
                'misses' => str_replace('.', ',', (string) $a['hardest_pair']['misses_per_game']),
            ]);
        }
        $lines[] = t('report.demo.optin', ['opted_in' => $a['opted_in'], 'signups' => $a['signups']]);

        return implode("\n\n", $lines);
    }

    /** Sentences of a useful size, in the order they appear. */
    public static function sentences(string $material): array
    {
        $parts = preg_split('/(?<=[.!?])\s+/u', CardGenerator::normalize($material)) ?: [];

        return array_values(array_filter($parts, static fn (string $s): bool => mb_strlen($s) >= 40 && mb_strlen($s) <= 240));
    }

    /** First run of meaningful words: "Medir a pressão em casa, ..." gives "Medir a pressão". */
    private static function title(string $sentence): string
    {
        $words = preg_split('/[^\p{L}\p{N}-]+/u', $sentence, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $picked = [];
        $meaningful = 0;
        foreach ($words as $word) {
            $lower = mb_strtolower($word);
            $isMeaningful = mb_strlen($word) >= 4 && !in_array($lower, self::BREAKERS, true);
            if ($isMeaningful) {
                $picked[] = $lower;
                if (++$meaningful === 3) {
                    break;
                }
            } elseif ($picked !== [] && in_array($lower, self::CONNECTORS, true)) {
                $picked[] = $lower;
            } elseif ($picked !== []) {
                break;
            }
        }
        while ($picked !== [] && in_array(end($picked), self::CONNECTORS, true)) {
            array_pop($picked);
        }
        $title = implode(' ', $picked);

        return mb_strtoupper(mb_substr($title, 0, 1)) . mb_substr($title, 1);
    }

    private static function shorten(string $text, int $max): string
    {
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);

        return rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,;:') . '…';
    }

    private static function longestWord(string $sentence): string
    {
        $words = preg_split('/[^\p{L}-]+/u', $sentence, -1, PREG_SPLIT_NO_EMPTY) ?: [''];
        usort($words, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return mb_strtolower($words[0]);
    }
}
