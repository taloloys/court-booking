<?php

namespace App\Services;

use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DirectorySearchParser
{
    public const MAX_RAW_LENGTH = 120;

    public const MAX_KEYWORDS = 6;

    public const MAX_TOKEN_LENGTH = 40;

    public function __construct(
        private readonly BusinessCategoryService $categoryService,
    ) {}

    /**
     * Parse a free-text directory search query into clean keyword tokens plus optional
     * natural date/time filters (e.g. "pickleball 2pm tomorrow", "ormoc salon", "2pm on Dec. 10, 2026").
     *
     * @return array{
     *     raw: string,
     *     keywords: array<int, string>,
     *     detected_date: ?string,
     *     detected_date_label: ?string,
     *     detected_time: ?string,
     *     detected_time_label: ?string,
     *     date_notice: ?string
     * }
     */
    public function parse(string $rawSearch, CarbonImmutable $todayManila, int $maxAdvanceDays = 14): array
    {
        $raw = mb_substr(trim($rawSearch), 0, self::MAX_RAW_LENGTH);
        if ($raw === '') {
            return [
                'raw' => '',
                'keywords' => [],
                'detected_date' => null,
                'detected_date_label' => null,
                'detected_time' => null,
                'detected_time_label' => null,
                'date_notice' => null,
            ];
        }

        $working = $raw;
        $detectedTime = null;
        $detectedTimeLabel = null;
        $detectedDate = null;
        $detectedDateLabel = null;
        $dateNotice = null;
        $maxDate = $todayManila->addDays($maxAdvanceDays);

        // 1. Detect explicit clock times like "2pm", "2:00 pm", "9 am"
        if (preg_match('/\b(?:at\s+)?(1[0-2]|0?[1-9])(?::([0-5]\d))?\s*(am|pm)\b/i', $working, $match) === 1) {
            $hour = (int) $match[1];
            $minute = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : 0;
            $meridiem = mb_strtolower($match[3]);

            if ($meridiem === 'pm' && $hour < 12) {
                $hour += 12;
            } elseif ($meridiem === 'am' && $hour === 12) {
                $hour = 0;
            }

            $detectedTime = sprintf('%02d:%02d:00', $hour, $minute);
            $detectedTimeLabel = CarbonImmutable::createFromTime($hour, $minute, 0, 'Asia/Manila')->format('g:i A');
            $working = preg_replace('/\b(?:at\s+)?(?:1[0-2]|0?[1-9])(?::[0-5]\d)?\s*(?:am|pm)\b/i', ' ', $working, 1) ?? $working;
        } elseif (preg_match('/\b(morning|afternoon|evening)\b/i', $working, $match) === 1) {
            $period = mb_strtolower($match[1]);
            $detectedTime = $period;
            $detectedTimeLabel = ucfirst($period);
            $working = preg_replace('/\b(?:in\s+the\s+)?(morning|afternoon|evening)\b/i', ' ', $working, 1) ?? $working;
        }

        // 2. Detect explicit dates: ISO ("2026-12-10"), Month Day ("Dec 10", "Dec. 10, 2026"), "today", "tomorrow"
        $monthPattern = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
        $parsedDate = null;

        if (preg_match('/\b(?:on\s+)?(\d{4}-\d{2}-\d{2})\b/i', $working, $match) === 1) {
            try {
                $parsedDate = CarbonImmutable::parse($match[1], 'Asia/Manila')->startOfDay();
                $working = preg_replace('/\b(?:on\s+)?\d{4}-\d{2}-\d{2}\b/i', ' ', $working, 1) ?? $working;
            } catch (\Throwable) {
                $parsedDate = null;
            }
        } elseif (preg_match('/\b(?:on\s+)?('.$monthPattern.')\.?\s+(\d{1,2})(?:st|nd|rd|th)?(?:,?\s+(\d{4}))?\b/i', $working, $match) === 1) {
            $monthToken = $match[1];
            $dayNum = (int) $match[2];
            $yearNum = isset($match[3]) && $match[3] !== '' ? (int) $match[3] : $todayManila->year;

            try {
                $candidate = CarbonImmutable::parse("{$monthToken} {$dayNum}, {$yearNum}", 'Asia/Manila')->startOfDay();
                if ((! isset($match[3]) || $match[3] === '') && $candidate->lessThan($todayManila)) {
                    $candidate = $candidate->addYear();
                }
                $parsedDate = $candidate;
                $working = preg_replace('/\b(?:on\s+)?(?:'.$monthPattern.')\.?\s+\d{1,2}(?:st|nd|rd|th)?(?:,?\s+\d{4})?\b/i', ' ', $working, 1) ?? $working;
            } catch (\Throwable) {
                $parsedDate = null;
            }
        } elseif (preg_match('/\b(?:on\s+)?(today|tomorrow)\b/i', $working, $match) === 1) {
            $word = mb_strtolower($match[1]);
            $parsedDate = $word === 'tomorrow' ? $todayManila->addDay() : $todayManila;
            $working = preg_replace('/\b(?:on\s+)?(today|tomorrow)\b/i', ' ', $working, 1) ?? $working;
        }

        if ($parsedDate !== null) {
            if ($parsedDate->lessThan($todayManila)) {
                $detectedDate = $todayManila->toDateString();
                $detectedDateLabel = $todayManila->format('D, M j, Y');
                $dateNotice = 'Past dates cannot be booked — showing today instead.';
            } elseif ($parsedDate->greaterThan($maxDate)) {
                $detectedDate = $maxDate->toDateString();
                $detectedDateLabel = $maxDate->format('D, M j, Y');
                $dateNotice = "Advance booking opens up to {$maxAdvanceDays} days ahead — showing {$detectedDateLabel}.";
            } else {
                $detectedDate = $parsedDate->toDateString();
                $detectedDateLabel = $parsedDate->format('D, M j, Y');
            }
        }

        // Remove dangling connector words only when a date or time was extracted
        if ($detectedDate !== null || $detectedTime !== null) {
            $working = preg_replace('/\b(?:on|at|for)\b/i', ' ', $working) ?? $working;
        }

        // Split remaining keywords cleanly and bound count/length to prevent query amplification
        $cleaned = preg_replace('/[^\p{L}\p{N}\+\-]+/u', ' ', $working) ?? $working;
        $rawTokens = array_values(array_filter(
            preg_split('/\s+/', trim($cleaned)) ?: [],
            static fn (string $token): bool => $token !== ''
        ));

        $tokens = [];
        $seenLower = [];
        foreach ($rawTokens as $token) {
            $bounded = mb_substr($token, 0, self::MAX_TOKEN_LENGTH);
            $lower = mb_strtolower($bounded);
            if ($bounded === '' || isset($seenLower[$lower])) {
                continue;
            }
            $seenLower[$lower] = true;
            $tokens[] = $bounded;

            if (count($tokens) >= self::MAX_KEYWORDS) {
                break;
            }
        }

        return [
            'raw' => $raw,
            'keywords' => $tokens,
            'detected_date' => $detectedDate,
            'detected_date_label' => $detectedDateLabel,
            'detected_time' => $detectedTime,
            'detected_time_label' => $detectedTimeLabel,
            'date_notice' => $dateNotice,
        ];
    }

    /**
     * Find category IDs whose name, slug, default unit label, summary, or keywords match a search token.
     *
     * @return array<int, int>
     */
    public function matchingCategoryIds(string $token): array
    {
        $needle = mb_strtolower(trim($token));
        if ($needle === '') {
            return [];
        }

        $matched = [];
        foreach ($this->categoryService->all() as $category) {
            $haystack = mb_strtolower(
                $category->name.' '.
                $category->slug.' '.
                $category->defaultUnitLabel().' '.
                ($category->summary ?? '').' '.
                ($category->search_keywords ?? '')
            );
            if (str_contains($haystack, $needle)) {
                $matched[] = $category->id;
            }
        }

        return $matched;
    }

    /**
     * Produce typo-tolerant "Did you mean…" search suggestions when a query returns zero matches.
     *
     * @param  array<int, string>  $keywords
     * @param  Collection<int, Business>  $allActiveBusinesses
     * @return array<int, string>
     */
    public function suggestCorrections(array $keywords, Collection $allActiveBusinesses, int $limit = 3): array
    {
        if ($keywords === [] || $allActiveBusinesses->isEmpty()) {
            return [];
        }

        $candidates = [];

        foreach ($allActiveBusinesses as $business) {
            $candidates[$business->name] = $this->tokenizeWords($business->name.' '.$business->categoryLabel().' '.$business->unit_label);

            foreach ($business->activeUnits as $unit) {
                $unitWords = $this->tokenizeWords($unit->name);
                if ($unitWords !== []) {
                    $candidates[$business->name] = array_values(array_unique(array_merge($candidates[$business->name], $unitWords)));
                }
            }
        }

        foreach ($this->categoryService->active() as $category) {
            $label = $category->name;
            $candidates[$label] = $this->tokenizeWords($label.' '.$category->defaultUnitLabel().' '.($category->search_keywords ?? ''));
        }

        $scored = [];
        $boundedKeywords = array_slice($keywords, 0, 4);

        foreach ($candidates as $suggestionLabel => $words) {
            $bestScore = 0.0;

            foreach ($boundedKeywords as $keyword) {
                $needle = mb_strtolower(mb_substr($keyword, 0, self::MAX_TOKEN_LENGTH));
                if (mb_strlen($needle) < 3) {
                    continue;
                }

                $maxDistance = mb_strlen($needle) >= 6 ? 2 : 1;

                foreach ($words as $word) {
                    if (mb_strlen($word) < 3 || mb_strlen($word) > self::MAX_TOKEN_LENGTH) {
                        continue;
                    }

                    $distance = levenshtein($needle, $word);
                    similar_text($needle, $word, $percent);

                    if ($distance <= $maxDistance || $percent >= 72.0) {
                        $score = $percent - ($distance * 8);
                        if ($score > $bestScore) {
                            $bestScore = $score;
                        }
                    }
                }
            }

            if ($bestScore > 0.0) {
                $scored[$suggestionLabel] = $bestScore;
            }
        }

        arsort($scored);

        return array_slice(array_keys($scored), 0, $limit);
    }

    /**
     * Explain why a business matched non-title search keywords (unit, promo, details, location, or category).
     *
     * @param  array<int, string>  $keywords
     */
    public function buildMatchReason(Business $business, array $keywords): ?string
    {
        if ($keywords === []) {
            return null;
        }

        $nameLower = mb_strtolower($business->name);
        $unmatchedByName = [];

        foreach ($keywords as $token) {
            $needle = mb_strtolower($token);
            if ($needle !== '' && ! str_contains($nameLower, $needle)) {
                $unmatchedByName[] = $token;
            }
        }

        // If every keyword is already right in the business title, no extra badge is needed
        if ($unmatchedByName === []) {
            return null;
        }

        foreach ($unmatchedByName as $token) {
            $needle = mb_strtolower($token);

            foreach ($business->activePromos as $promo) {
                $promoHaystack = mb_strtolower(($promo->badge_text ?? '').' '.$promo->title.' '.($promo->description ?? ''));
                if (str_contains($promoHaystack, $needle)) {
                    return 'Promo: '.($promo->badge_text ?: $promo->title);
                }
            }

            foreach ($business->activeUnits as $unit) {
                $unitHaystack = mb_strtolower($unit->name.' '.($unit->description ?? ''));
                if (str_contains($unitHaystack, $needle)) {
                    return 'Unit: '.$unit->name;
                }
            }

            if (str_contains(mb_strtolower((string) $business->description), $needle)) {
                return 'Details: “'.$token.'”';
            }

            if (str_contains(mb_strtolower($business->address), $needle)) {
                return 'Area: '.$business->address;
            }

            if (in_array($business->business_category_id, $this->matchingCategoryIds($token), true)) {
                return 'Category: '.$business->categoryLabel();
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function tokenizeWords(string $text): array
    {
        $cleaned = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)) ?? '';

        return array_values(array_filter(
            preg_split('/\s+/', trim($cleaned)) ?: [],
            static fn (string $word): bool => $word !== ''
        ));
    }
}
