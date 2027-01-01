<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification
{
    public function __construct(
        public int $taskId,
        public string $taskTitle,
        public ?string $dueDate = null,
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

        return [
            'category' => 'task',
            'title' => __('messages.notifications.task.assigned_title', [], $locale),
            'message' => __('messages.notifications.task.assigned_message', ['title' => $this->taskTitle], $locale),
            'url' => route('tasks.index'),
            'task_id' => $this->taskId,
            'due_date' => $this->dueDate,
        ];
    }
}
