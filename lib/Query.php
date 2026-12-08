<?php

namespace Klxm\Quickbar;

use rex_user;

use function addcslashes;
use function count;
use function ctype_digit;
use function implode;
use function max;
use function mb_strlen;
use function mb_strpos;
use function mb_strtolower;
use function preg_match;
use function preg_quote;
use function preg_split;
use function str_starts_with;
use function trim;

use const PREG_SPLIT_NO_EMPTY;

/** Command palette input as passed to a {@see Provider} source */
final class Query
{
    /** @var list<string> search terms, lowercase */
    public readonly array $words;

    public function __construct(
        /** Input without prefix ("m: logo" → "logo") */
        public readonly string $term,
        public readonly rex_user $user,
        /** Maximum number of results for this group */
        public readonly int $limit,
        /** Searching only this source (via prefix) */
        public readonly bool $scoped = false,
    ) {
        $this->words = preg_split('/\s+/u', mb_strtolower(trim($term)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    public function isEmpty(): bool
    {
        return [] === $this->words;
    }

    /** The input is a number (e.g. an article ID) */
    public function isId(): bool
    {
        return 1 === count($this->words) && ctype_digit($this->words[0]);
    }

    /** Pattern for SQL LIKE: '%input%' (wildcards escaped); with several terms only the longest */
    public function like(): string
    {
        $longest = '';
        foreach ($this->words as $w) {
            if (mb_strlen($w) > mb_strlen($longest)) {
                $longest = $w;
            }
        }

        return '%' . addcslashes($longest, '%_\\') . '%';
    }

    /**
     * Relevance of a result, 0 = no match. All search terms must occur in one of the texts; the first text
     * (usually the title) weighs most: equal > starts with > word start > contains.
     */
    public function score(?string $title, ?string ...$more): int
    {
        if ($this->isEmpty()) {
            return 1;
        }
        $title = mb_strtolower((string) $title);
        $all = $title . ' ' . mb_strtolower(implode(' ', $more));
        $phrase = implode(' ', $this->words);

        $score = 0;
        foreach ($this->words as $word) {
            if (false === mb_strpos($all, $word)) {
                return 0;
            }
            if (str_starts_with($title, $word)) {
                $score += 30;
            } elseif (1 === preg_match('/(^|[\s\-_\/.›>|(])' . preg_quote($word, '/') . '/u', $title)) {
                $score += 20;
            } elseif (false !== mb_strpos($title, $word)) {
                $score += 10;
            } else {
                $score += 2;
            }
        }
        if ($title === $phrase) {
            $score += 100;
        } elseif (str_starts_with($title, $phrase)) {
            $score += 40;
        }

        // shorter titles first on equal score
        return $score * 100 + max(0, 99 - mb_strlen($title));
    }
}
