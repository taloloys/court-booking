<?php

namespace App\Enums;

enum StaffPermission: string
{
    case CheckIn = 'check_in';
    case ManageWalkIns = 'manage_walk_ins';
    case ManageWaitlists = 'manage_waitlists';
    case RescheduleBookings = 'reschedule_bookings';
    case MarkNoShow = 'mark_no_show';
    case HostOpenPlay = 'host_open_play';
    case VerifyQrPayments = 'verify_qr_payments';

    public function label(): string
    {
        return match ($this) {
            self::CheckIn => 'QR & Code Check-In',
            self::ManageWalkIns => 'Walk-In Slot Block / Unblock',
            self::ManageWaitlists => 'Promote Waitlist Queues',
            self::RescheduleBookings => 'Reschedule & Rain Override',
            self::MarkNoShow => 'Mark No-Show',
            self::HostOpenPlay => 'Host Open Play Rotations',
            self::VerifyQrPayments => 'Verify Customer QR Payments',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::CheckIn => 'Scan customer QR passes, open /owner/check-in, and check in confirmed reservations.',
            self::ManageWalkIns => 'Lock open slots as physical walk-ins and release walk-in blocks on the agenda.',
            self::ManageWaitlists => 'Promote the #1 waitlisted customer into an open slot.',
            self::RescheduleBookings => 'Move bookings across same-rate slots/dates (including weather/rain overrides).',
            self::MarkNoShow => 'Mark confirmed bookings as No-Show and free their slot lock.',
            self::HostOpenPlay => 'View Open Play sessions and run live check-ins, walk-ins, and 4-player rotations.',
            self::VerifyQrPayments => 'Opt-in: view customer QR payment screenshots and approve or reject pending holds.',
        };
    }

    public function isDefaultEnabled(): bool
    {
        return $this !== self::VerifyQrPayments;
    }

    public function isSensitiveOptIn(): bool
    {
        return $this === self::VerifyQrPayments;
    }

    /**
     * @return array<int, self>
     */
    public static function availableCases(bool $supportsOpenPlay = true): array
    {
        if ($supportsOpenPlay) {
            return self::cases();
        }

        return array_values(array_filter(
            self::cases(),
            static fn (self $perm): bool => $perm !== self::HostOpenPlay,
        ));
    }

    /**
     * @return array<int, string>
     */
    public static function defaultValuesFor(bool $supportsOpenPlay = true): array
    {
        return array_values(array_map(
            static fn (self $perm): string => $perm->value,
            array_filter(self::availableCases($supportsOpenPlay), static fn (self $perm): bool => $perm->isDefaultEnabled()),
        ));
    }

    /**
     * @return array<string, array{label: string, description: string, permissions: array<int, string>}>
     */
    public static function presetsFor(bool $supportsOpenPlay = true): array
    {
        $presets = self::presets();
        if ($supportsOpenPlay) {
            return $presets;
        }

        foreach ($presets as $key => $preset) {
            $presets[$key]['permissions'] = array_values(array_filter(
                $preset['permissions'],
                static fn (string $value): bool => $value !== self::HostOpenPlay->value,
            ));
        }

        return $presets;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $perm): string => $perm->value, self::cases());
    }

    /**
     * @return array<int, string>
     */
    public static function defaultValues(): array
    {
        return array_values(array_map(
            static fn (self $perm): string => $perm->value,
            array_filter(self::cases(), static fn (self $perm): bool => $perm->isDefaultEnabled()),
        ));
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return array<int, string>
     */
    public static function sanitize(array $raw): array
    {
        $lookup = array_flip(array_map(static fn (mixed $v): string => (string) $v, $raw));

        return array_values(array_filter(
            self::values(),
            static fn (string $value): bool => array_key_exists($value, $lookup),
        ));
    }

    /**
     * @return array<string, array{label: string, description: string, permissions: array<int, string>}>
     */
    public static function presets(): array
    {
        return [
            'standard' => [
                'label' => 'Standard Operations',
                'description' => 'All floor operations except customer QR payment approval.',
                'permissions' => self::defaultValues(),
            ],
            'front_desk' => [
                'label' => 'Front Desk Only',
                'description' => 'QR check-in and 1-tap walk-in slot blocking only.',
                'permissions' => [self::CheckIn->value, self::ManageWalkIns->value],
            ],
            'view_only' => [
                'label' => 'View-Only Agenda',
                'description' => 'Read-only access to the live daily schedule.',
                'permissions' => [],
            ],
            'full_ops' => [
                'label' => 'Full Ops + QR Verify',
                'description' => 'All operational controls including customer QR payment receipt verification.',
                'permissions' => self::values(),
            ],
        ];
    }
}
