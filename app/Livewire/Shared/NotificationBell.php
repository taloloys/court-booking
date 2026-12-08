<?php

namespace App\Livewire\Shared;

use App\Models\UserNotification;
use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class NotificationBell extends Component
{
    public string $tone = 'auto';

    public bool $compact = false;

    public string $filter = 'all';

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'unread'], true) ? $filter : 'all';
    }

    public function markAsRead(int $notificationId): void
    {
        $this->baseQuery()
            ->whereKey($notificationId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function openNotification(int $notificationId): mixed
    {
        $notification = $this->baseQuery()
            ->whereKey($notificationId)
            ->first();

        if ($notification === null) {
            return null;
        }

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        $url = is_string($notification->action_url) ? trim($notification->action_url) : '';
        if ($url !== '' && str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $this->redirect($url);
        }

        return null;
    }

    public function markAllAsRead(): void
    {
        $this->baseQuery()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function clearRead(): void
    {
        $this->baseQuery()
            ->whereNotNull('read_at')
            ->delete();
    }

    /**
     * Strictly scope every query and mutation to the currently signed-in user
     * or the current guest visitor's server-session-tracked booking codes.
     *
     * @return Builder<UserNotification>
     */
    private function baseQuery(): Builder
    {
        if (auth()->check()) {
            return UserNotification::query()->forUser((int) auth()->id());
        }

        return UserNotification::query()->forGuestBookingCodes(
            NotificationService::recentGuestBookingCodes(),
        );
    }

    public function render(): View
    {
        $isAuthenticated = auth()->check();
        $trackedCodes = $isAuthenticated ? [] : NotificationService::recentGuestBookingCodes();

        $unreadCount = (clone $this->baseQuery())->unread()->count();
        $readCount = (clone $this->baseQuery())->whereNotNull('read_at')->count();

        $notifications = (clone $this->baseQuery())
            ->when($this->filter === 'unread', fn (Builder $query): Builder => $query->unread())
            ->latest('id')
            ->limit(20)
            ->get();

        return view('livewire.shared.notification-bell', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'readCount' => $readCount,
            'isAuthenticated' => $isAuthenticated,
            'hasTrackedPasses' => $trackedCodes !== [],
        ]);
    }
}
