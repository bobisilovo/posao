<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class AbsenceDecidedNotification extends Notification
{
    public function __construct(
        public int $absenceId,
        public bool $approved,
        public ?string $note = null,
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
            'category' => 'absence',
            'title' => __('messages.notifications.absence.'.$key.'_title', [], $locale),
            'message' => $this->approved
                ? __('messages.notifications.absence.approved_message', [], $locale)
                : __('messages.notifications.absence.rejected_message', ['note' => $this->note ?? '-'], $locale),
            'url' => route('absences.index'),
            'absence_id' => $this->absenceId,
            'approved' => $this->approved,
            'note' => $this->note,
        ];
    }
}
