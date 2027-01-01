<?php

namespace App\Enums;

enum SportType: string
{
    case Pickleball = 'pickleball';
    case Badminton = 'badminton';
    case Basketball = 'basketball';
    case Tennis = 'tennis';
    case Volleyball = 'volleyball';
    case Futsal = 'futsal';
    case TableTennis = 'table_tennis';
    case Padel = 'padel';
    case Billiards = 'billiards';
    case Bowling = 'bowling';
    case Golf = 'golf';
    case Swimming = 'swimming';
    case Boxing = 'boxing';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Pickleball => 'Pickleball',
            self::Badminton => 'Badminton',
            self::Basketball => 'Basketball',
            self::Tennis => 'Tennis',
            self::Volleyball => 'Volleyball',
            self::Futsal => 'Futsal / Soccer',
            self::TableTennis => 'Table Tennis',
            self::Padel => 'Padel',
            self::Billiards => 'Billiards / Pool',
            self::Bowling => 'Bowling',
            self::Golf => 'Golf / Driving Range',
            self::Swimming => 'Swimming',
            self::Boxing => 'Boxing / Martial Arts',
            self::Other => 'Other Sport',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Pickleball => 'Pickleball',
            self::Badminton => 'Badminton',
            self::Basketball => 'Basketball',
            self::Tennis => 'Tennis',
            self::Volleyball => 'Volleyball',
            self::Futsal => 'Futsal',
            self::TableTennis => 'Table Tennis',
            self::Padel => 'Padel',
            self::Billiards => 'Billiards',
            self::Bowling => 'Bowling',
            self::Golf => 'Golf',
            self::Swimming => 'Swimming',
            self::Boxing => 'Boxing',
            self::Other => 'Other Sport',
        };
    }

    /**
     * Multi-word and single-word search phrases/synonyms for natural-language detection.
     *
     * @return array<int, string>
     */
    public function synonyms(): array
    {
        return match ($this) {
            self::Pickleball => ['pickleball', 'pickle ball'],
            self::Badminton => ['badminton', 'shuttlecock'],
            self::Basketball => ['basketball', 'hoops'],
            self::Tennis => ['lawn tennis', 'tennis'],
            self::Volleyball => ['volleyball', 'volley ball'],
            self::Futsal => ['futsal', 'soccer', 'football'],
            self::TableTennis => ['table tennis', 'ping pong', 'pingpong'],
            self::Padel => ['padel'],
            self::Billiards => ['billiards', 'billiard'],
            self::Bowling => ['bowling'],
            self::Golf => ['driving range', 'golf'],
            self::Swimming => ['swimming pool', 'swimming'],
            self::Boxing => ['martial arts', 'muay thai', 'boxing', 'mma'],
            self::Other => [],
        };
    }

    /**
     * Single-token discipline keywords that must never fall back to unrelated sports.
     *
     * @return array<int, string>
     */
    public function singleTokenKeywords(): array
    {
        return match ($this) {
            self::Pickleball => ['pickleball'],
            self::Badminton => ['badminton', 'shuttlecock'],
            self::Basketball => ['basketball'],
            self::Tennis => ['tennis'],
            self::Volleyball => ['volleyball'],
            self::Futsal => ['futsal', 'soccer', 'football'],
            self::TableTennis => ['pingpong'],
            self::Padel => ['padel'],
            self::Billiards => ['billiards', 'billiard'],
            self::Bowling => ['bowling'],
            self::Golf => ['golf'],
            self::Swimming => ['swimming'],
            self::Boxing => ['boxing', 'mma'],
            self::Other => [],
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }

    /**
     * Filter and deduplicate an array of raw sport type values, preserving enum order.
     *
     * @param  array<int, mixed>  $raw
     * @return array<int, string>
     */
    public static function sanitizeValues(array $raw): array
    {
        $valid = [];
        foreach ($raw as $item) {
            $value = $item instanceof self ? $item->value : trim((string) $item);
            $enum = self::tryFrom($value);
            if ($enum !== null) {
                $valid[$enum->value] = true;
            }
        }

        $ordered = [];
        foreach (self::cases() as $case) {
            if (isset($valid[$case->value])) {
                $ordered[] = $case->value;
            }
        }

        return $ordered;
    }

    /**
     * All single-token distinct sport keywords across every sport discipline.
     *
     * @return array<int, string>
     */
    public static function allDistinctKeywords(): array
    {
        $all = [];
        foreach (self::cases() as $case) {
            foreach ($case->singleTokenKeywords() as $kw) {
                $all[$kw] = true;
            }
        }

        return array_keys($all);
    }

    /**
     * Match a single normalized search token against distinct sport disciplines.
     *
     * @return array<int, string>
     */
    public static function matchingValuesForToken(string $token): array
    {
        $needle = mb_strtolower(trim($token));
        if ($needle === '') {
            return [];
        }

        $matched = [];
        foreach (self::cases() as $case) {
            if (in_array($needle, $case->singleTokenKeywords(), true)) {
                $matched[] = $case->value;
            }
        }

        return $matched;
    }

    /**
     * Detect explicit sport phrases inside a raw search query (longest phrases first so
     * "table tennis" matches TableTennis before "tennis" matches Tennis).
     *
     * @return array<int, array{value: string, phrase: string}>
     */
    public static function matchedPhrasesInQuery(string $query): array
    {
        $working = mb_strtolower($query);
        if (trim($working) === '') {
            return [];
        }

        $phraseCandidates = [];
        foreach (self::cases() as $case) {
            foreach ($case->synonyms() as $phrase) {
                $phraseCandidates[] = [
                    'value' => $case->value,
                    'phrase' => $phrase,
                    'length' => mb_strlen($phrase),
                ];
            }
        }

        usort($phraseCandidates, static fn (array $a, array $b): int => $b['length'] <=> $a['length']);

        $matches = [];
        $seenValues = [];

        foreach ($phraseCandidates as $candidate) {
            $pattern = '/\b'.preg_quote($candidate['phrase'], '/').'s?\b/i';
            if (preg_match($pattern, $working) === 1) {
                if (! isset($seenValues[$candidate['value']])) {
                    $seenValues[$candidate['value']] = true;
                    $matches[] = [
                        'value' => $candidate['value'],
                        'phrase' => $candidate['phrase'],
                    ];
                }
                // Consume matched phrase so "table tennis" does not also trigger "tennis"
                $working = preg_replace($pattern, ' ', $working) ?? $working;
            }
        }

        return $matches;
    }

    /**
     * Strip matched sport phrases from a search query so they don't also filter as raw text tokens.
     */
    public static function stripMatchedPhrases(string $query): string
    {
        $matches = self::matchedPhrasesInQuery($query);
        if ($matches === []) {
            return $query;
        }

        $working = $query;
        foreach ($matches as $match) {
            $pattern = '/\b'.preg_quote($match['phrase'], '/').'s?\b/i';
            $working = preg_replace($pattern, ' ', $working) ?? $working;
        }

        return $working;
    }

    /**
     * Light typo-matching for single-word sport keywords (e.g. "Badmintion" -> Badminton,
     * "Picleball" -> Pickleball) so minor spelling mistakes still resolve cleanly.
     *
     * @return array<int, array{value: string, token: string}>
     */
    public static function fuzzyMatchedTokensInQuery(string $query): array
    {
        if (trim($query) === '') {
            return [];
        }

        preg_match_all('/\b[a-zA-Z]{5,40}\b/', $query, $tokenMatches);
        $tokens = $tokenMatches[0] ?? [];
        if ($tokens === []) {
            return [];
        }

        $matches = [];
        $seenValues = [];

        foreach ($tokens as $rawToken) {
            $needle = mb_strtolower($rawToken);
            $candidates = [$needle];
            if (mb_strlen($needle) >= 6 && str_ends_with($needle, 's')) {
                $candidates[] = mb_substr($needle, 0, -1);
            }

            $bestCase = null;
            $bestDistance = PHP_INT_MAX;
            $bestPercent = 0.0;

            foreach (self::cases() as $case) {
                foreach ($case->singleTokenKeywords() as $keyword) {
                    $maxDistance = mb_strlen($keyword) >= 7 ? 2 : 1;

                    foreach ($candidates as $candidate) {
                        if (abs(mb_strlen($candidate) - mb_strlen($keyword)) > $maxDistance) {
                            continue;
                        }

                        $distance = levenshtein($candidate, $keyword);
                        if ($distance === 0 || $distance > $maxDistance) {
                            continue;
                        }

                        similar_text($candidate, $keyword, $percent);
                        if ($percent < 70.0) {
                            continue;
                        }

                        if ($distance < $bestDistance || ($distance === $bestDistance && $percent > $bestPercent)) {
                            $bestDistance = $distance;
                            $bestPercent = $percent;
                            $bestCase = $case;
                        }
                    }
                }
            }

            if ($bestCase !== null) {
                if (! isset($seenValues[$bestCase->value])) {
                    $seenValues[$bestCase->value] = true;
                    $matches[] = [
                        'value' => $bestCase->value,
                        'token' => $rawToken,
                    ];
                }
            }
        }

        return $matches;
    }

    /**
     * Infer sport type values from existing business/unit text (used for safe legacy backfill).
     *
     * @return array<int, string>
     */
    public static function inferFromText(string $text): array
    {
        $matches = self::matchedPhrasesInQuery($text);

        return self::sanitizeValues(array_column($matches, 'value'));
    }
}
