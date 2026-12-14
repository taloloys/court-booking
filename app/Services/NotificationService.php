<?php

namespace App\Services;

use App\Enums\StaffPermission;
use App\Enums\UserRole;
use App\Models\Business;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NotificationService
{
    public const SESSION_RECENT_CODES_KEY = 'rally.recent_booking_codes';

    public const MAX_TRACKED_GUEST_CODES = 10;

    /**
     * Track a guest booking code in the browser session so public customers
     * receive live notifications in their bell for all recent bookings.
     */
    public static function trackGuestBookingCode(?string $bookingCode): void
    {
        $clean = strtoupper(trim((string) $bookingCode));
        if ($clean === '') {
            return;
        }

        session()->put('rally.last_booking_code', $clean);

        $existing = session(self::SESSION_RECENT_CODES_KEY, []);
        $codes = is_array($existing) ? $existing : [];
        $codes = array_values(array_filter(
            array_map(static fn (mixed $code): string => strtoupper(trim((string) $code)), $codes),
            static fn (string $code): bool => $code !== '' && $code !== $clean,
        ));

        array_unshift($codes, $clean);
        session()->put(self::SESSION_RECENT_CODES_KEY, array_slice($codes, 0, self::MAX_TRACKED_GUEST_CODES));
    }

    /**
     * Retrieve all server-session-tracked guest booking codes for the current visitor.
     *
     * @return array<int, string>
     */
    public static function recentGuestBookingCodes(): array
    {
        $codes = [];
        $stored = session(self::SESSION_RECENT_CODES_KEY, []);
        if (is_array($stored)) {
            foreach ($stored as $code) {
                $clean = strtoupper(trim((string) $code));
                if ($clean !== '') {
                    $codes[] = $clean;
                }
            }
        }

        $last = strtoupper(trim((string) session('rally.last_booking_code', '')));
        if ($last !== '' && ! in_array($last, $codes, true)) {
            array_unshift($codes, $last);
        }

        return array_values(array_slice(array_unique($codes), 0, self::MAX_TRACKED_GUEST_CODES));
    }

    /**
     * Send an in-app notification to a specific authenticated user.
     */
    public function notifyUser(
        User|int $user,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl = null,
        string $severity = UserNotification::SEVERITY_INFO,
        Business|int|null $business = null,
        ?string $bookingCode = null,
    ): UserNotification {
        $userId = $user instanceof User ? $user->id : $user;
        $businessId = $business instanceof Business ? $business->id : $business;

        return UserNotification::query()->create([
            'user_id' => $userId,
            'business_id' => $businessId,
            'booking_code' => $bookingCode ? strtoupper(trim($bookingCode)) : null,
            'type' => Str::limit(trim($type), 64, ''),
            'severity' => $this->normalizeSeverity($severity),
            'title' => Str::limit(trim($title), 160, '…'),
            'body' => Str::limit(trim($body), 500, '…'),
            'action_url' => $this->sanitizeActionUrl($actionUrl),
        ]);
    }

    /**
     * Notify all active Super Admin accounts (optionally excluding the acting admin).
     */
    public function notifySuperAdmins(
        string $type,
        string $title,
        string $body,
        ?string $actionUrl = null,
        string $severity = UserNotification::SEVERITY_INFO,
        Business|int|null $business = null,
        ?int $excludeUserId = null,
    ): int {
        $admins = User::query()
            ->where('role', UserRole::SuperAdmin->value)
            ->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'))
            ->when($excludeUserId !== null, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->get(['id']);

        return $this->insertForUsers($admins, $type, $title, $body, $actionUrl, $severity, $business);
    }

    /**
     * Notify all active Business Owners strictly belonging to a specific business.
     */
    public function notifyBusinessOwners(
        Business|int $business,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl = null,
        string $severity = UserNotification::SEVERITY_INFO,
        ?int $excludeUserId = null,
        ?string $bookingCode = null,
    ): int {
        $businessId = $business instanceof Business ? $business->id : $business;

        $owners = User::query()
            ->where('business_id', $businessId)
            ->where('role', UserRole::BusinessOwner->value)
            ->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'))
            ->when($excludeUserId !== null, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->get(['id']);

        return $this->insertForUsers($owners, $type, $title, $body, $actionUrl, $severity, $businessId, $bookingCode);
    }

    /**
     * Notify active Business Owners AND active Business Staff of a business.
     * When $requiredStaffPermission is provided, only staff who hold that permission are notified.
     */
    public function notifyBusinessTeam(
        Business|int $business,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl = null,
        string $severity = UserNotification::SEVERITY_INFO,
        ?StaffPermission $requiredStaffPermission = null,
        ?int $excludeUserId = null,
        ?string $bookingCode = null,
    ): int {
        $businessId = $business instanceof Business ? $business->id : $business;

        $members = User::query()
            ->where('business_id', $businessId)
            ->whereIn('role', [UserRole::BusinessOwner->value, UserRole::BusinessStaff->value])
            ->where(fn ($q) => $q->where('is_active', true)->orWhereNull('is_active'))
            ->when($excludeUserId !== null, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->get(['id', 'role', 'business_id', 'is_active', 'staff_permissions']);

        $recipients = $members->filter(static function (User $member) use ($requiredStaffPermission): bool {
            if ($member->isBusinessOwner()) {
                return true;
            }

            if ($requiredStaffPermission === null) {
                return true;
            }

            return $member->hasStaffPermission($requiredStaffPermission);
        });

        return $this->insertForUsers($recipients, $type, $title, $body, $actionUrl, $severity, $businessId, $bookingCode);
    }

    /**
     * Create a guest-scoped notification tied to a specific Digital Booking Pass code.
     */
    public function notifyGuestBooking(
        string $bookingCode,
        Business|int|null $business,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl = null,
        string $severity = UserNotification::SEVERITY_INFO,
    ): UserNotification {
        $cleanCode = strtoupper(trim($bookingCode));
        $businessId = $business instanceof Business ? $business->id : $business;
        $resolvedUrl = $actionUrl ?? "/bookings/{$cleanCode}";

        return UserNotification::query()->create([
            'user_id' => null,
            'business_id' => $businessId,
            'booking_code' => $cleanCode,
            'type' => Str::limit(trim($type), 64, ''),
            'severity' => $this->normalizeSeverity($severity),
            'title' => Str::limit(trim($title), 160, '…'),
            'body' => Str::limit(trim($body), 500, '…'),
            'action_url' => $this->sanitizeActionUrl($resolvedUrl),
        ]);
    }

    /**
     * Send deduplicated once-per-day expiry warnings for businesses expiring within $withinDays.
     */
    public function notifyExpiringSubscriptionsSoon(int $withinDays = Business::SUBSCRIPTION_WARNING_DAYS): int
    {
        $sent = 0;
        $todayStart = now('Asia/Manila')->startOfDay()->timezone(config('app.timezone', 'Asia/Manila'));

        $businesses = Business::query()
            ->where('is_manually_suspended', false)
            ->get();

        foreach ($businesses as $business) {
            if (! $business->isExpiringSoon($withinDays)) {
                continue;
            }

            $alreadyNotifiedToday = UserNotification::query()
                ->where('business_id', $business->id)
                ->where('type', 'subscription.expiring_soon')
                ->where('created_at', '>=', $todayStart)
                ->exists();

            if ($alreadyNotifiedToday) {
                continue;
            }

            $badge = $business->subscriptionBadgeText();

            $sent += $this->notifyBusinessOwners(
                business: $business,
                type: 'subscription.expiring_soon',
                title: 'Subscription Expiring Soon — Please Settle Payment',
                body: "{$business->name} ({$badge}). Please settle your ₱700/mo renewal in Settings to keep your bookings uninterrupted.",
                actionUrl: '/owner/settings#subscription-renewal',
                severity: UserNotification::SEVERITY_WARNING,
            );

            $sent += $this->notifySuperAdmins(
                type: 'subscription.expiring_soon',
                title: 'Partner Subscription Expiring Soon',
                body: "{$business->name} is expiring soon ({$badge}).",
                actionUrl: '/admin/businesses?subscriptionFilter=expiring',
                severity: UserNotification::SEVERITY_WARNING,
                business: $business,
            );
        }

        return $sent;
    }

    /**
     * Send deduplicated once-per-day high-priority overdue warnings during the 5-day Past Due grace window.
     */
    public function notifyPastDueSubscriptions(): int
    {
        $sent = 0;
        $todayStart = now('Asia/Manila')->startOfDay()->timezone(config('app.timezone', 'Asia/Manila'));

        $businesses = Business::query()
            ->subscriptionPastDue()
            ->get();

        foreach ($businesses as $business) {
            if (! $business->isInGracePeriod()) {
                continue;
            }

            $alreadyNotifiedToday = UserNotification::query()
                ->where('business_id', $business->id)
                ->where('type', 'subscription.past_due')
                ->where('created_at', '>=', $todayStart)
                ->exists();

            if ($alreadyNotifiedToday) {
                continue;
            }

            $graceDaysLeft = $business->graceDaysRemaining() ?? 1;
            $daysLabel = $graceDaysLeft === 1 ? '1 day' : "{$graceDaysLeft} days";
            $graceCutoffLabel = $business->gracePeriodEndsAt()?->timezone('Asia/Manila')->format('M j, Y') ?? 'cutoff';

            $sent += $this->notifyBusinessOwners(
                business: $business,
                type: 'subscription.past_due',
                title: 'Payment Overdue — Please Settle ₱700/mo',
                body: "{$business->name} is past due ({$daysLabel} left in your 5-day grace period). Please settle your ₱700/mo payment before {$graceCutoffLabel} to avoid workspace suspension.",
                actionUrl: '/owner/settings#subscription-renewal',
                severity: UserNotification::SEVERITY_DANGER,
            );

            $sent += $this->notifySuperAdmins(
                type: 'subscription.past_due',
                title: 'Partner Payment Overdue (Grace Period)',
                body: "{$business->name} is past due with {$daysLabel} left in the 5-day grace period (cutoff {$graceCutoffLabel}).",
                actionUrl: '/admin/businesses?subscriptionFilter=past_due',
                severity: UserNotification::SEVERITY_WARNING,
                business: $business,
            );
        }

        return $sent;
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function insertForUsers(
        Collection $users,
        string $type,
        string $title,
        string $body,
        ?string $actionUrl,
        string $severity,
        Business|int|null $business = null,
        ?string $bookingCode = null,
    ): int {
        if ($users->isEmpty()) {
            return 0;
        }

        $now = now();
        $businessId = $business instanceof Business ? $business->id : $business;
        $cleanType = Str::limit(trim($type), 64, '');
        $cleanSeverity = $this->normalizeSeverity($severity);
        $cleanTitle = Str::limit(trim($title), 160, '…');
        $cleanBody = Str::limit(trim($body), 500, '…');
        $cleanUrl = $this->sanitizeActionUrl($actionUrl);
        $cleanCode = $bookingCode ? strtoupper(trim($bookingCode)) : null;

        $rows = [];
        foreach ($users as $user) {
            $rows[] = [
                'user_id' => $user->id,
                'business_id' => $businessId,
                'booking_code' => $cleanCode,
                'type' => $cleanType,
                'severity' => $cleanSeverity,
                'title' => $cleanTitle,
                'body' => $cleanBody,
                'action_url' => $cleanUrl,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        UserNotification::query()->insert($rows);

        return count($rows);
    }

    private function normalizeSeverity(string $severity): string
    {
        return in_array($severity, [
            UserNotification::SEVERITY_INFO,
            UserNotification::SEVERITY_SUCCESS,
            UserNotification::SEVERITY_WARNING,
            UserNotification::SEVERITY_DANGER,
        ], true) ? $severity : UserNotification::SEVERITY_INFO;
    }

    private function sanitizeActionUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || ! str_starts_with($trimmed, '/') || str_starts_with($trimmed, '//')) {
            return null;
        }

        return Str::limit($trimmed, 255, '');
    }
}
