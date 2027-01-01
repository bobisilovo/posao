<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class WorkSessionReviewedNotification extends Notification
{
    public function __construct(
        public int $workSessionId,
        public bool $approved,
        public ?string $reason = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $locale = $notifiable instanceof User ? $notifiable->preferredLocale() : app()->getLocale();
        $key = $this->approved ? 'approved' : 'rejected';

        return [
            'category' => 'work_session',
            'title' => __('messages.notifications.work_session.'.$key.'_title', [], $locale),
            'message' => $this->approved
                ? __('messages.notifications.work_session.approved_message', [], $locale)
                : __('messages.notifications.work_session.rejected_message', ['reason' => $this->reason ?? '-'], $locale),
            'url' => route('home'),
            'work_session_id' => $this->workSessionId,
            'approved' => $this->approved,
            'reason' => $this->reason,
        ];
    }
}
