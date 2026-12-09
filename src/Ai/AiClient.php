<?php

declare(strict_types=1);

/** Raised when the model declines a request. Nothing from that response is kept. */
final class AiRefusal extends RuntimeException
{
}

/** Raised for API or transport failures, with a message safe to show in the admin. */
final class AiFailure extends RuntimeException
{
}

interface AiClient
{
    /** Shown next to every output, so demo text is never mistaken for model output. */
    public function label(): string;

    public function isDemo(): bool;

    /**
     * Proposes card pairs and quiz questions from approved material.
     * The result is untrusted: CardGenerator::verify() must filter it before anything is stored.
     *
     * @return array{cards: list<array{title: string, fact: string, quote: string}>,
     *               quiz: list<array{question: string, options: list<string>, answer_index: int, quote: string}>}
     */
    public function proposeCards(string $material, int $pairs): array;

    /** Writes the post-event report from aggregate numbers only (see Repo::stats()). */
    public function eventReport(string $eventName, array $aggregates): string;
}
