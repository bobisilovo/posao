<?php

namespace App\Notifications;

use App\Support\Transliteration;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $expireMinutes = (int) config(
            'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            60,
        );

        $name = Transliteration::forLocale($notifiable->first_name ?? '');

        return (new MailMessage)
            ->subject(__('messages.password_reset.subject'))
            ->greeting(__('messages.password_reset.greeting', ['name' => $name]))
            ->line(__('messages.password_reset.intro'))
            ->action(__('messages.password_reset.action'), $url)
            ->line(__('messages.password_reset.expire', ['count' => $expireMinutes]))
            ->line(__('messages.password_reset.outro'))
            ->salutation(__('messages.password_reset.salutation', [
                'app' => Transliteration::forLocale(config('app.name')),
            ]));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [];
    }
}
