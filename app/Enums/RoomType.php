<?php

namespace App\Enums;

enum RoomType: string
{
    // Stays & Lodging
    case Single = 'single';
    case GoodFor2 = 'good_for_2';
    case Double = 'double';
    case Family = 'family';
    case Barkada = 'barkada';
    case DormBed = 'dorm_bed';
    case StudioUnit = 'studio_unit';

    // Work, Study & Dining
    case StudyDesk = 'study_desk';
    case Table = 'table';
    case Booth = 'booth';
    case PrivateRoom = 'private_room';

    // Events & Venues
    case MeetingRoom = 'meeting_room';
    case FunctionHall = 'function_hall';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Single Room',
            self::GoodFor2 => 'Good for 2',
            self::Double => 'Double / Queen',
            self::Family => 'Family Room',
            self::Barkada => 'Barkada / Group',
            self::DormBed => 'Dorm / Bedspace',
            self::StudioUnit => 'Studio / Apartment',
            self::StudyDesk => 'Study Desk / Cubicle',
            self::Table => 'Table',
            self::Booth => 'Booth / Group Table',
            self::PrivateRoom => 'Private Room / Pod',
            self::MeetingRoom => 'Meeting / Conference',
            self::FunctionHall => 'Function Hall',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Single => 'Single',
            self::GoodFor2 => 'Good for 2',
            self::Double => 'Double / Queen',
            self::Family => 'Family Room',
            self::Barkada => 'Barkada',
            self::DormBed => 'Bedspace',
            self::StudioUnit => 'Studio Unit',
            self::StudyDesk => 'Study Desk',
            self::Table => 'Table',
            self::Booth => 'Booth',
            self::PrivateRoom => 'Private Room',
            self::MeetingRoom => 'Meeting Room',
            self::FunctionHall => 'Function Hall',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::Single,
            self::GoodFor2,
            self::Double,
            self::Family,
            self::Barkada,
            self::DormBed,
            self::StudioUnit => 'Stays & Lodging',

            self::StudyDesk,
            self::Table,
            self::Booth,
            self::PrivateRoom => 'Work, Study & Dining',

            self::MeetingRoom,
            self::FunctionHall => 'Events & Venues',
        };
    }

    /**
     * Search phrases and synonyms for natural-language matching.
     *
     * @return array<int, string>
     */
    public function synonyms(): array
    {
        return match ($this) {
            self::Single => ['single room', 'single', 'solo room', 'solo'],
            self::GoodFor2 => ['good for 2', 'good for two', 'for 2', '2 pax', 'two pax', 'couple room', 'couple', 'twin room', 'twin'],
            self::Double => ['double room', 'double', 'queen room', 'queen'],
            self::Family => ['family room', 'family'],
            self::Barkada => ['barkada room', 'barkada', 'group room'],
            self::DormBed => ['dorm bed', 'dormitory', 'dorm', 'bedspace', 'bed space', 'bunk'],
            self::StudioUnit => ['studio unit', 'studio apartment', 'apartment', 'studio'],
            self::StudyDesk => ['study desk', 'study cubicle', 'cubicle', 'desk'],
            self::Table => ['cafe table', 'study table', 'table'],
            self::Booth => ['group table', 'booth'],
            self::PrivateRoom => ['private room', 'private pod', 'pod'],
            self::MeetingRoom => ['meeting room', 'conference room', 'conference', 'boardroom', 'meeting'],
            self::FunctionHall => ['function hall', 'event hall', 'banquet hall', 'events hall', 'hall'],
        };
    }

    /**
     * Single-token safe matching terms (excludes overly generic words like "for", "2", "room", "group").
     *
     * @return array<int, string>
     */
    private function tokenKeywords(): array
    {
        return match ($this) {
            self::Single => ['single', 'solo'],
            self::GoodFor2 => ['couple', 'twin'],
            self::Double => ['double', 'queen'],
            self::Family => ['family'],
            self::Barkada => ['barkada'],
            self::DormBed => ['dorm', 'dormitory', 'bedspace', 'bunk'],
            self::StudioUnit => ['studio', 'apartment'],
            self::StudyDesk => ['cubicle', 'desk'],
            self::Table => ['table'],
            self::Booth => ['booth'],
            self::PrivateRoom => ['pod'],
            self::MeetingRoom => ['meeting', 'conference', 'boardroom'],
            self::FunctionHall => ['function', 'banquet', 'hall'],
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
     * Grouped options ready for HTML <optgroup> selects.
     *
     * @return array<string, array<int, self>>
     */
    public static function groupedOptions(): array
    {
        $grouped = [];
        foreach (self::cases() as $case) {
            $grouped[$case->group()][] = $case;
        }

        return $grouped;
    }

    /**
     * Match a single normalized search token against safe room-type keywords.
     *
     * @return array<int, string>
     */
    public static function matchingValuesForToken(string $token): array
    {
        $needle = mb_strtolower(trim($token));
        if ($needle === '' || mb_strlen($needle) < 3) {
            return [];
        }

        $matches = [];
        foreach (self::cases() as $case) {
            $valueMatch = str_replace('_', ' ', $case->value) === $needle;
            $labelLower = mb_strtolower($case->label());
            $shortLower = mb_strtolower($case->shortLabel());

            if ($valueMatch || $labelLower === $needle || $shortLower === $needle) {
                $matches[] = $case->value;

                continue;
            }

            foreach ($case->tokenKeywords() as $keyword) {
                if ($needle === $keyword || (mb_strlen($needle) >= 4 && str_starts_with($keyword, $needle))) {
                    $matches[] = $case->value;
                    break;
                }
            }
        }

        return array_values(array_unique($matches));
    }

    /**
     * Match multi-word room-type phrases in a raw search query (e.g. "good for 2", "family room", "function hall").
     *
     * @return array<int, array{value: string, phrase: string}>
     */
    public static function matchedPhrasesInQuery(string $rawQuery): array
    {
        $normalized = trim((string) (preg_replace('/\s+/', ' ', mb_strtolower($rawQuery)) ?? ''));
        if ($normalized === '') {
            return [];
        }

        $matched = [];
        foreach (self::cases() as $case) {
            $phrases = array_unique(array_merge(
                [mb_strtolower($case->label()), mb_strtolower($case->shortLabel())],
                $case->synonyms(),
            ));

            // Check longest phrases first so "family room" beats "family"
            usort($phrases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

            foreach ($phrases as $phrase) {
                if (! str_contains($phrase, ' ')) {
                    continue;
                }

                $pattern = '/(?<![a-z0-9])'.preg_quote($phrase, '/').'(?![a-z0-9])/i';
                if (preg_match($pattern, $normalized) === 1) {
                    $matched[] = [
                        'value' => $case->value,
                        'phrase' => $phrase,
                    ];
                    break;
                }
            }
        }

        return $matched;
    }

    /**
     * Return just the matched room-type enum values for multi-word phrases inside a raw search query.
     *
     * @return array<int, string>
     */
    public static function matchingValuesForQuery(string $rawQuery): array
    {
        return array_values(array_unique(array_column(self::matchedPhrasesInQuery($rawQuery), 'value')));
    }

    /**
     * Strip matched multi-word room-type phrases from a raw query so loose words like "for" or "2"
     * are not matched independently against unrelated venue fields.
     */
    public static function stripMatchedPhrases(string $rawQuery): string
    {
        $phrases = array_column(self::matchedPhrasesInQuery($rawQuery), 'phrase');
        if ($phrases === []) {
            return $rawQuery;
        }

        usort($phrases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        $working = $rawQuery;
        foreach ($phrases as $phrase) {
            $pattern = '/(?<![a-z0-9])'.preg_quote($phrase, '/').'(?![a-z0-9])/i';
            $working = preg_replace($pattern, ' ', $working) ?? $working;
        }

        return trim((string) (preg_replace('/\s+/', ' ', $working) ?? $working));
    }
}
