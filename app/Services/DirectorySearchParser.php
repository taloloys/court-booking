<?php

namespace App\Services;

use App\Enums\RoomType;
use App\Enums\SportType;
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
     * natural date/time/range/duration filters (e.g. "2pm on 12-15-2026", "2-5pm on Dec. 15, 2026",
     * "court 2 hours tomorrow", "ormoc salon").
     *
     * @return array{
     *     raw: string,
     *     keywords: array<int, string>,
     *     detected_date: ?string,
     *     detected_date_label: ?string,
     *     detected_time: ?string,
     *     detected_end_time: ?string,
     *     detected_duration_hours: ?int,
     *     detected_time_label: ?string,
     *     detected_room_types: array<int, string>,
     *     detected_sport_types: array<int, string>,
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
                'detected_end_time' => null,
                'detected_duration_hours' => null,
                'detected_time_label' => null,
                'detected_room_types' => [],
                'detected_sport_types' => [],
                'date_notice' => null,
            ];
        }

        $working = $raw;
        $detectedTime = null;
        $detectedEndTime = null;
        $detectedDurationHours = null;
        $detectedTimeLabel = null;
        $detectedDate = null;
        $detectedDateLabel = null;
        $dateNotice = null;
        $maxDate = $todayManila->addDays($maxAdvanceDays);

        // 1. Detect explicit time ranges FIRST (e.g. "2-5pm", "2pm-5pm", "2 to 5 pm", "10am-12pm", "2:30-4:30pm")
        $timeRangePattern = '/\b(?:from\s+|at\s+)?(1[0-2]|0?[1-9])(?::([0-5]\d))?\s*(am|pm)?\s*(?:-|–|—|\bto\b)\s*(1[0-2]|0?[1-9])(?::([0-5]\d))?\s*(am|pm)\b/i';
        if (preg_match($timeRangePattern, $working, $match) === 1) {
            $startRawHour = (int) $match[1];
            $startMinute = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : 0;
            $startMeridiem = isset($match[3]) && $match[3] !== '' ? mb_strtolower($match[3]) : null;

            $endRawHour = (int) $match[4];
            $endMinute = isset($match[5]) && $match[5] !== '' ? (int) $match[5] : 0;
            $endMeridiem = mb_strtolower($match[6]);

            $endHour = $this->to24Hour($endRawHour, $endMeridiem);
            $endTotalMinutes = ($endHour * 60) + $endMinute;

            if ($startMeridiem !== null) {
                $startHour = $this->to24Hour($startRawHour, $startMeridiem);
            } else {
                // Infer omitted start meridiem (e.g. "2-5pm" -> 14:00-17:00, "11-2pm" -> 11:00-14:00)
                $sameMeridiemHour = $this->to24Hour($startRawHour, $endMeridiem);
                if (($sameMeridiemHour * 60) + $startMinute < $endTotalMinutes) {
                    $startHour = $sameMeridiemHour;
                } else {
                    $flippedMeridiem = $endMeridiem === 'pm' ? 'am' : 'pm';
                    $startHour = $this->to24Hour($startRawHour, $flippedMeridiem);
                }
            }

            $startTotalMinutes = ($startHour * 60) + $startMinute;
            if ($endTotalMinutes === 0 && $startTotalMinutes > 0) {
                $endTotalMinutes = 1440;
            }
            $diffMinutes = $endTotalMinutes - $startTotalMinutes;

            if ($diffMinutes >= 30 && $diffMinutes <= 720) {
                $detectedTime = sprintf('%02d:%02d:00', $startHour, $startMinute);
                $detectedEndTime = sprintf('%02d:%02d:00', $endHour, $endMinute);
                $detectedDurationHours = max(1, (int) ceil($diffMinutes / 60));

                $startLabel = CarbonImmutable::createFromTime($startHour, $startMinute, 0, 'Asia/Manila')->format('g:i A');
                $endLabel = CarbonImmutable::createFromTime($endHour, $endMinute, 0, 'Asia/Manila')->format('g:i A');
                $detectedTimeLabel = "{$startLabel} – {$endLabel}";

                $working = preg_replace($timeRangePattern, ' ', $working, 1) ?? $working;
            }
        }

        // 1b. Detect 24-hour time ranges ("14:00 - 17:00", "14:00-17:00", "09:00 to 11:00")
        if ($detectedTime === null) {
            $range24Pattern = '/\b(?:from\s+|at\s+)?([01]?\d|2[0-3]):([0-5]\d)\s*(?:-|–|—|\bto\b)\s*([01]?\d|2[0-3]):([0-5]\d)\b/i';
            if (preg_match($range24Pattern, $working, $match) === 1) {
                $startHour = (int) $match[1];
                $startMinute = (int) $match[2];
                $endHour = (int) $match[3];
                $endMinute = (int) $match[4];
                $startTotalMinutes = ($startHour * 60) + $startMinute;
                $endTotalMinutes = ($endHour * 60) + $endMinute;
                if ($endTotalMinutes === 0 && $startTotalMinutes > 0) {
                    $endTotalMinutes = 1440;
                }
                $diffMinutes = $endTotalMinutes - $startTotalMinutes;

                if ($diffMinutes >= 30 && $diffMinutes <= 720) {
                    $detectedTime = sprintf('%02d:%02d:00', $startHour, $startMinute);
                    $detectedEndTime = sprintf('%02d:%02d:00', $endHour, $endMinute);
                    $detectedDurationHours = max(1, (int) ceil($diffMinutes / 60));

                    $startLabel = CarbonImmutable::createFromTime($startHour, $startMinute, 0, 'Asia/Manila')->format('g:i A');
                    $endLabel = CarbonImmutable::createFromTime($endHour, $endMinute, 0, 'Asia/Manila')->format('g:i A');
                    $detectedTimeLabel = "{$startLabel} – {$endLabel}";

                    $working = preg_replace($range24Pattern, ' ', $working, 1) ?? $working;
                }
            }
        }

        // 2. Detect single explicit clock times ("2pm", "2:00 pm", "9 am", "14:00") or day periods ("morning", "afternoon", "evening")
        if ($detectedTime === null) {
            if (preg_match('/\b(?:at\s+)?(1[0-2]|0?[1-9])(?::([0-5]\d))?\s*(am|pm)\b/i', $working, $match) === 1) {
                $hour = $this->to24Hour((int) $match[1], mb_strtolower($match[3]));
                $minute = isset($match[2]) && $match[2] !== '' ? (int) $match[2] : 0;

                $detectedTime = sprintf('%02d:%02d:00', $hour, $minute);
                $detectedTimeLabel = CarbonImmutable::createFromTime($hour, $minute, 0, 'Asia/Manila')->format('g:i A');
                $working = preg_replace('/\b(?:at\s+)?(?:1[0-2]|0?[1-9])(?::[0-5]\d)?\s*(?:am|pm)\b/i', ' ', $working, 1) ?? $working;
            } elseif (preg_match('/\b(?:at\s+)?([01]?\d|2[0-3]):([0-5]\d)\b/i', $working, $match) === 1) {
                $hour = (int) $match[1];
                $minute = (int) $match[2];

                $detectedTime = sprintf('%02d:%02d:00', $hour, $minute);
                $detectedTimeLabel = CarbonImmutable::createFromTime($hour, $minute, 0, 'Asia/Manila')->format('g:i A');
                $working = preg_replace('/\b(?:at\s+)?(?:[01]?\d|2[0-3]):[0-5]\d\b/i', ' ', $working, 1) ?? $working;
            } elseif (preg_match('/\b(morning|afternoon|evening)\b/i', $working, $match) === 1) {
                $period = mb_strtolower($match[1]);
                $detectedTime = $period;
                $detectedTimeLabel = ucfirst($period);
                $working = preg_replace('/\b(?:in\s+the\s+)?(morning|afternoon|evening)\b/i', ' ', $working, 1) ?? $working;
            }
        }

        // 3. Detect explicit duration ("2 hours", "3 hrs", "for 2 hrs") without interfering with promos like "3+1 hrs"
        if ($detectedEndTime === null && preg_match('/(?<![+\d])\b(?:for\s+)?([1-8])\s*(?:hours?|hrs?)\b/i', $working, $match) === 1) {
            $hours = (int) $match[1];
            $detectedDurationHours = $hours;
            $working = preg_replace('/(?<![+\d])\b(?:for\s+)?[1-8]\s*(?:hours?|hrs?)\b/i', ' ', $working, 1) ?? $working;

            if ($detectedTime !== null && preg_match('/^\d{2}:\d{2}:\d{2}$/', $detectedTime) === 1) {
                [$h, $m] = array_map('intval', explode(':', $detectedTime));
                $endMinutes = ($h * 60) + $m + ($hours * 60);
                if ($endMinutes <= (23 * 60) + 59) {
                    $endH = intdiv($endMinutes, 60);
                    $endM = $endMinutes % 60;
                    $detectedEndTime = sprintf('%02d:%02d:00', $endH, $endM);
                    $startLabel = CarbonImmutable::createFromTime($h, $m, 0, 'Asia/Manila')->format('g:i A');
                    $endLabel = CarbonImmutable::createFromTime($endH, $endM, 0, 'Asia/Manila')->format('g:i A');
                    $detectedTimeLabel = "{$startLabel} – {$endLabel}";
                }
            }
        }

        // 4. Detect explicit dates:
        //    ISO ("2026-12-15"), numeric ("12-15-2026", "12/15/2026", "12/15/26", "15-12-2026", "12/15"),
        //    Month Day ("Dec 15", "Dec. 15, 2026"), Day Month ("15 Dec 2026"), "today", "tomorrow"/"tmrw"
        $monthPattern = 'jan(?:uary)?|feb(?:ruary)?|mar(?:ch)?|apr(?:il)?|may|jun(?:e)?|jul(?:y)?|aug(?:ust)?|sep(?:t(?:ember)?)?|oct(?:ober)?|nov(?:ember)?|dec(?:ember)?';
        $parsedDate = null;

        if (preg_match('/\b(?:on\s+)?(\d{4})-(\d{2})-(\d{2})\b/i', $working, $match) === 1) {
            $yearNum = (int) $match[1];
            $monthNum = (int) $match[2];
            $dayNum = (int) $match[3];
            if (checkdate($monthNum, $dayNum, $yearNum)) {
                $parsedDate = CarbonImmutable::create($yearNum, $monthNum, $dayNum, 0, 0, 0, 'Asia/Manila')->startOfDay();
                $working = preg_replace('/\b(?:on\s+)?\d{4}-\d{2}-\d{2}\b/i', ' ', $working, 1) ?? $working;
            }
        } elseif (preg_match('/\b(?:on\s+)?(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{2}|\d{4})\b/i', $working, $match) === 1) {
            $first = (int) $match[1];
            $second = (int) $match[2];
            $yearNum = (int) $match[3];
            if ($yearNum < 100) {
                $yearNum += 2000;
            }

            // Default to PH/US MM-DD-YYYY; gracefully accept unambiguous DD-MM-YYYY (e.g. 15-12-2026)
            [$monthNum, $dayNum] = ($first > 12 && $second <= 12)
                ? [$second, $first]
                : [$first, $second];

            if (checkdate($monthNum, $dayNum, $yearNum)) {
                $parsedDate = CarbonImmutable::create($yearNum, $monthNum, $dayNum, 0, 0, 0, 'Asia/Manila')->startOfDay();
                $working = preg_replace('/\b(?:on\s+)?\d{1,2}[\/\-]\d{1,2}[\/\-](?:\d{2}|\d{4})\b/i', ' ', $working, 1) ?? $working;
            }
        } elseif (preg_match('/\b(?:on\s+)?(1[0-2]|0?[1-9])\/([12]\d|3[01]|0?[1-9])\b/i', $working, $match) === 1) {
            $monthNum = (int) $match[1];
            $dayNum = (int) $match[2];
            $yearNum = $todayManila->year;

            if (checkdate($monthNum, $dayNum, $yearNum)) {
                $candidate = CarbonImmutable::create($yearNum, $monthNum, $dayNum, 0, 0, 0, 'Asia/Manila')->startOfDay();
                if ($candidate->lessThan($todayManila)) {
                    $candidate = $candidate->addYear();
                }
                $parsedDate = $candidate;
                $working = preg_replace('/\b(?:on\s+)?(?:1[0-2]|0?[1-9])\/(?:[12]\d|3[01]|0?[1-9])\b/i', ' ', $working, 1) ?? $working;
            }
        } elseif (preg_match('/\b(?:on\s+)?('.$monthPattern.')(?:\.\s*|\s+)(\d{1,2})(?:st|nd|rd|th)?(?:,?\s+(\d{4}))?\b/i', $working, $match) === 1) {
            $monthToken = $match[1];
            $dayNum = (int) $match[2];
            $yearNum = isset($match[3]) && $match[3] !== '' ? (int) $match[3] : $todayManila->year;

            try {
                $candidate = CarbonImmutable::parse("{$monthToken} {$dayNum}, {$yearNum}", 'Asia/Manila')->startOfDay();
                if ((! isset($match[3]) || $match[3] === '') && $candidate->lessThan($todayManila)) {
                    $candidate = $candidate->addYear();
                }
                $parsedDate = $candidate;
                $working = preg_replace('/\b(?:on\s+)?(?:'.$monthPattern.')(?:\.\s*|\s+)\d{1,2}(?:st|nd|rd|th)?(?:,?\s+\d{4})?\b/i', ' ', $working, 1) ?? $working;
            } catch (\Throwable) {
                $parsedDate = null;
            }
        } elseif (preg_match('/\b(?:on\s+)?(\d{1,2})(?:st|nd|rd|th)?\s+('.$monthPattern.')\.?(?:,?\s+(\d{4}))?\b/i', $working, $match) === 1) {
            $dayNum = (int) $match[1];
            $monthToken = $match[2];
            $yearNum = isset($match[3]) && $match[3] !== '' ? (int) $match[3] : $todayManila->year;

            try {
                $candidate = CarbonImmutable::parse("{$monthToken} {$dayNum}, {$yearNum}", 'Asia/Manila')->startOfDay();
                if ((! isset($match[3]) || $match[3] === '') && $candidate->lessThan($todayManila)) {
                    $candidate = $candidate->addYear();
                }
                $parsedDate = $candidate;
                $working = preg_replace('/\b(?:on\s+)?\d{1,2}(?:st|nd|rd|th)?\s+(?:'.$monthPattern.')\.?(?:,?\s+\d{4})?\b/i', ' ', $working, 1) ?? $working;
            } catch (\Throwable) {
                $parsedDate = null;
            }
        } elseif (preg_match('/\b(?:on\s+)?(today|tomorrow|tmrw)\b/i', $working, $match) === 1) {
            $word = mb_strtolower($match[1]);
            $parsedDate = in_array($word, ['tomorrow', 'tmrw'], true) ? $todayManila->addDay() : $todayManila;
            $working = preg_replace('/\b(?:on\s+)?(today|tomorrow|tmrw)\b/i', ' ', $working, 1) ?? $working;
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

        // 5. Detect multi-word room/space type phrases BEFORE connector cleanup (so "good for 2" isn't split by removing "for")
        $matchedRoomTypePhrases = RoomType::matchedPhrasesInQuery($working);
        $detectedRoomTypes = array_values(array_unique(array_column($matchedRoomTypePhrases, 'value')));
        if ($matchedRoomTypePhrases !== []) {
            $working = RoomType::stripMatchedPhrases($working);
        }

        // 5b. Detect explicit sport discipline phrases (e.g. "pickleball", "badminton", "table tennis")
        $matchedSportPhrases = SportType::matchedPhrasesInQuery($working);
        $detectedSportTypes = array_values(array_unique(array_column($matchedSportPhrases, 'value')));
        if ($matchedSportPhrases !== []) {
            $working = SportType::stripMatchedPhrases($working);
        }

        // 5c. Light typo-matching for single-word sport keywords (e.g. "Badmintion", "Picleball")
        $fuzzySportMatches = SportType::fuzzyMatchedTokensInQuery($working);
        if ($fuzzySportMatches !== []) {
            foreach ($fuzzySportMatches as $fuzzyMatch) {
                if (! in_array($fuzzyMatch['value'], $detectedSportTypes, true)) {
                    $detectedSportTypes[] = $fuzzyMatch['value'];
                }
                $tokenPattern = '/\b'.preg_quote($fuzzyMatch['token'], '/').'\b/i';
                $working = preg_replace($tokenPattern, ' ', $working) ?? $working;
            }
        }

        // Remove dangling connector words only when a date, time, or duration was extracted
        if ($detectedDate !== null || $detectedTime !== null || $detectedDurationHours !== null) {
            $working = preg_replace('/\b(?:on|at|for|from)\b/i', ' ', $working) ?? $working;
        }

        // Split remaining keywords cleanly and bound count/length to prevent query amplification
        $cleaned = preg_replace('/[^\p{L}\p{N}\+\-]+/u', ' ', $working) ?? $working;
        $rawTokens = array_values(array_filter(
            preg_split('/\s+/', trim($cleaned)) ?: [],
            static fn (string $token): bool => $token !== '' && preg_match('/[\p{L}\p{N}]/u', $token) === 1
        ));

        $fillerWords = [
            'a', 'an', 'the', 'in', 'near', 'of', 'to', 'and',
            'book', 'booking', 'reserve', 'reservation',
            'available', 'vacant', 'slot', 'slots',
            'find', 'need', 'want', 'looking', 'please', 'pls',
        ];
        $hasScheduleFilter = $detectedDate !== null
            || $detectedTime !== null
            || $detectedDurationHours !== null
            || $detectedRoomTypes !== []
            || $detectedSportTypes !== [];

        $nonFillerTokens = array_values(array_filter(
            $rawTokens,
            static fn (string $token): bool => ! in_array(mb_strtolower($token), $fillerWords, true)
        ));

        // Strip conversational booking fillers whenever a real keyword or date/time/duration is present
        $effectiveRawTokens = ($nonFillerTokens !== [] || $hasScheduleFilter) ? $nonFillerTokens : $rawTokens;

        $tokens = [];
        $seenLower = [];
        foreach ($effectiveRawTokens as $token) {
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
            'detected_end_time' => $detectedEndTime,
            'detected_duration_hours' => $detectedDurationHours,
            'detected_time_label' => $detectedTimeLabel,
            'detected_room_types' => $detectedRoomTypes,
            'detected_sport_types' => $detectedSportTypes,
            'date_notice' => $dateNotice,
        ];
    }

    private function to24Hour(int $hour12, string $meridiem): int
    {
        if ($meridiem === 'pm' && $hour12 < 12) {
            return $hour12 + 12;
        }

        if ($meridiem === 'am' && $hour12 === 12) {
            return 0;
        }

        return $hour12;
    }

    /**
     * Expand a search token into normalized lowercase variants (e.g. plural -> singular: "salons" -> "salon").
     *
     * @return array<int, string>
     */
    public function tokenVariants(string $token): array
    {
        $needle = mb_strtolower(trim($token));
        if ($needle === '') {
            return [];
        }

        $variants = [$needle];
        $len = mb_strlen($needle);

        if ($len >= 5 && str_ends_with($needle, 'ies')) {
            $variants[] = mb_substr($needle, 0, -3).'y';
        } elseif ($len >= 5 && preg_match('/(?:ch|sh|x|z)es$/', $needle) === 1) {
            $variants[] = mb_substr($needle, 0, -2);
        } elseif (
            $len >= 4
            && str_ends_with($needle, 's')
            && ! str_ends_with($needle, 'ss')
            && ! str_ends_with($needle, 'us')
            && ! str_ends_with($needle, 'is')
        ) {
            $variants[] = mb_substr($needle, 0, -1);
        }

        return array_values(array_unique($variants));
    }

    /**
     * Match a single normalized search token against structured room-type keywords/synonyms.
     *
     * @return array<int, string>
     */
    public function matchingRoomTypeValues(string $token): array
    {
        return RoomType::matchingValuesForToken($token);
    }

    /**
     * Determine whether a token names a specific sport discipline that should only
     * match venues explicitly offering that sport (never broad sibling sports).
     */
    public function isDistinctSportKeyword(string $token): bool
    {
        $distinctKeywords = SportType::allDistinctKeywords();
        foreach ($this->tokenVariants($token) as $variant) {
            if (in_array($variant, $distinctKeywords, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find category IDs whose core identity (name, slug, or default unit label) matches a search token.
     *
     * @return array<int, int>
     */
    public function matchingCoreCategoryIds(string $token): array
    {
        $variants = $this->tokenVariants($token);
        if ($variants === []) {
            return [];
        }

        $matched = [];
        foreach ($this->categoryService->all() as $category) {
            $haystack = mb_strtolower(
                $category->name.' '.
                $category->slug.' '.
                $category->defaultUnitLabel()
            );
            foreach ($variants as $variant) {
                if (str_contains($haystack, $variant)) {
                    $matched[] = $category->id;
                    break;
                }
            }
        }

        return $matched;
    }

    /**
     * Find category IDs whose name, slug, default unit label, summary, or keywords match a search token.
     *
     * Distinct sport discipline keywords (e.g. "pickleball", "badminton", "tennis") are excluded from
     * broad category fallback so searching one sport never returns unrelated venues in Sports & Courts.
     *
     * @return array<int, int>
     */
    public function matchingCategoryIds(string $token): array
    {
        $variants = $this->tokenVariants($token);
        if ($variants === []) {
            return [];
        }

        $isDistinctSport = $this->isDistinctSportKeyword($token);
        $matched = [];
        foreach ($this->categoryService->all() as $category) {
            $coreHaystack = mb_strtolower(
                $category->name.' '.
                $category->slug.' '.
                $category->defaultUnitLabel()
            );

            $haystack = $isDistinctSport
                ? $coreHaystack
                : mb_strtolower(
                    $coreHaystack.' '.
                    ($category->summary ?? '').' '.
                    ($category->search_keywords ?? '')
                );

            foreach ($variants as $variant) {
                if (str_contains($haystack, $variant)) {
                    $matched[] = $category->id;
                    break;
                }
            }
        }

        return $matched;
    }

    /**
     * When a keyword directly matches one or more businesses (by title, details, units, promos,
     * room type, or core category identity), drop weaker sibling businesses that only matched via
     * broad category search_keywords fallback.
     *
     * @param  Collection<int, Business>  $businesses
     * @param  array<int, string>  $keywords
     * @return Collection<int, Business>
     */
    public function prioritizeDirectMatches(Collection $businesses, array $keywords): Collection
    {
        $filtered = $businesses;

        foreach ($keywords as $token) {
            if ($filtered->isEmpty()) {
                break;
            }

            $strongMatches = $filtered
                ->filter(fn (Business $business): bool => $this->businessStronglyMatchesToken($business, $token))
                ->values();

            if ($strongMatches->isNotEmpty()) {
                $filtered = $strongMatches;
            }
        }

        return $filtered;
    }

    /**
     * Check whether a business matches a keyword directly (or via its category's core identity)
     * rather than solely through broad category synonym keywords.
     */
    public function businessStronglyMatchesToken(Business $business, string $token): bool
    {
        $variants = $this->tokenVariants($token);
        if ($variants === []) {
            return false;
        }

        if (in_array($business->business_category_id, $this->matchingCoreCategoryIds($token), true)) {
            return true;
        }

        $businessHaystack = mb_strtolower(
            $business->name.' '.
            $business->address.' '.
            ($business->description ?? '').' '.
            $business->unit_label.' '.
            ($business->session_label ?? '')
        );

        foreach ($variants as $variant) {
            if (str_contains($businessHaystack, $variant)) {
                return true;
            }
        }

        $matchingRoomTypes = $this->matchingRoomTypeValues($token);

        foreach ($business->activeUnits as $unit) {
            if (
                $matchingRoomTypes !== []
                && $unit->room_type !== null
                && in_array($unit->room_type->value, $matchingRoomTypes, true)
            ) {
                return true;
            }

            $unitHaystack = mb_strtolower($unit->name.' '.($unit->description ?? ''));
            foreach ($variants as $variant) {
                if (str_contains($unitHaystack, $variant)) {
                    return true;
                }
            }
        }

        foreach ($business->activePromos as $promo) {
            $promoHaystack = mb_strtolower(($promo->badge_text ?? '').' '.$promo->title.' '.($promo->description ?? ''));
            foreach ($variants as $variant) {
                if (str_contains($promoHaystack, $variant)) {
                    return true;
                }
            }
        }

        return false;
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
                $unitText = $unit->name.($unit->room_type !== null ? ' '.($unit->roomTypeLabel() ?? '') : '');
                $unitWords = $this->tokenizeWords($unitText);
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
     * Explain why a business matched non-title search keywords (sport, unit, room type, promo, details, location, or category).
     *
     * @param  array<int, string>  $keywords
     * @param  array<int, string>  $detectedRoomTypes
     * @param  array<int, string>  $detectedSportTypes
     */
    public function buildMatchReason(
        Business $business,
        array $keywords,
        array $detectedRoomTypes = [],
        array $detectedSportTypes = [],
    ): ?string {
        $nameLower = mb_strtolower($business->name);

        if ($detectedSportTypes !== []) {
            foreach ($detectedSportTypes as $sportVal) {
                $sportEnum = SportType::tryFrom($sportVal);
                if ($sportEnum !== null && $business->hasSportType($sportEnum)) {
                    if (! str_contains($nameLower, mb_strtolower($sportEnum->shortLabel()))) {
                        return 'Sport: '.$sportEnum->shortLabel();
                    }
                }
            }
        }

        if ($detectedRoomTypes !== []) {
            foreach ($business->activeUnits as $unit) {
                if ($unit->room_type !== null && in_array($unit->room_type->value, $detectedRoomTypes, true)) {
                    $label = $unit->roomTypeLabel();
                    if ($label !== null && ! str_contains($nameLower, mb_strtolower($label))) {
                        return 'Room Type: '.$label;
                    }
                }
            }
        }

        if ($keywords === []) {
            return null;
        }

        $unmatchedByName = [];

        foreach ($keywords as $token) {
            $variants = $this->tokenVariants($token);
            $matchesName = false;
            foreach ($variants as $variant) {
                if (str_contains($nameLower, $variant)) {
                    $matchesName = true;
                    break;
                }
            }
            if ($variants !== [] && ! $matchesName) {
                $unmatchedByName[] = $token;
            }
        }

        // If every keyword is already right in the business title, no extra badge is needed
        if ($unmatchedByName === []) {
            return null;
        }

        foreach ($unmatchedByName as $token) {
            $variants = $this->tokenVariants($token);

            foreach ($business->activePromos as $promo) {
                $promoHaystack = mb_strtolower(($promo->badge_text ?? '').' '.$promo->title.' '.($promo->description ?? ''));
                foreach ($variants as $variant) {
                    if (str_contains($promoHaystack, $variant)) {
                        return 'Promo: '.($promo->badge_text ?: $promo->title);
                    }
                }
            }

            $matchingRoomTypes = $this->matchingRoomTypeValues($token);
            if ($matchingRoomTypes !== []) {
                foreach ($business->activeUnits as $unit) {
                    if ($unit->room_type !== null && in_array($unit->room_type->value, $matchingRoomTypes, true)) {
                        $label = $unit->roomTypeLabel();
                        if ($label !== null) {
                            return 'Room Type: '.$label;
                        }
                    }
                }
            }

            foreach ($business->activeUnits as $unit) {
                $unitHaystack = mb_strtolower($unit->name.' '.($unit->description ?? ''));
                foreach ($variants as $variant) {
                    if (str_contains($unitHaystack, $variant)) {
                        return 'Unit: '.$unit->name;
                    }
                }
            }

            $descLower = mb_strtolower((string) $business->description);
            foreach ($variants as $variant) {
                if (str_contains($descLower, $variant)) {
                    return 'Details: “'.$token.'”';
                }
            }

            $addrLower = mb_strtolower($business->address);
            foreach ($variants as $variant) {
                if (str_contains($addrLower, $variant)) {
                    return 'Area: '.$business->address;
                }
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
