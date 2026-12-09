<?php

declare(strict_types=1);

/**
 * The gate between a generator (model or demo) and the review queue.
 * A proposal survives only if its quote appears word for word in the material
 * the organizer pasted. Survivors are stored as drafts; approval is a human step.
 */
final class CardGenerator
{
    public const MIN_QUOTE = 12;
    public const MAX_MATERIAL = 20000;

    /** Collapses whitespace so line breaks in the pasted text do not break the comparison. */
    public static function normalize(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    public static function quoteIsInMaterial(string $quote, string $material): bool
    {
        $quote = self::normalize($quote);

        return mb_strlen($quote) >= self::MIN_QUOTE && str_contains(self::normalize($material), $quote);
    }

    /**
     * @return array{cards: array, quiz: array, dropped: int} dropped counts proposals removed here.
     */
    public static function verify(array $proposal, string $material): array
    {
        $cards = $quiz = [];
        $dropped = 0;

        foreach ($proposal['cards'] ?? [] as $card) {
            $title = self::normalize((string) ($card['title'] ?? ''));
            $fact = self::normalize((string) ($card['fact'] ?? ''));
            $quote = (string) ($card['quote'] ?? '');
            if ($title === '' || $fact === '' || !self::quoteIsInMaterial($quote, $material)) {
                $dropped++;
                continue;
            }
            $cards[] = ['title' => mb_substr($title, 0, 40), 'fact' => mb_substr($fact, 0, 140), 'quote' => self::normalize($quote)];
        }

        foreach ($proposal['quiz'] ?? [] as $q) {
            $question = self::normalize((string) ($q['question'] ?? ''));
            $options = array_values(array_filter(array_map(static fn ($o): string => self::normalize((string) $o), (array) ($q['options'] ?? [])), static fn (string $o): bool => $o !== ''));
            $answer = $q['answer_index'] ?? -1;
            $quote = (string) ($q['quote'] ?? '');
            if ($question === '' || count($options) < 2 || count($options) > 4 || !is_int($answer) || !isset($options[$answer])
                || !self::quoteIsInMaterial($quote, $material)) {
                $dropped++;
                continue;
            }
            $quiz[] = ['question' => mb_substr($question, 0, 200), 'options' => $options, 'answer_index' => $answer, 'quote' => self::normalize($quote)];
        }

        return ['cards' => $cards, 'quiz' => $quiz, 'dropped' => $dropped];
    }
}
