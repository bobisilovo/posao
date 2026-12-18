<?php

namespace App\Notifications;

/**
 * Synchronous localized reset notification used by the Filament panel.
 *
 * Filament sends its own notification through the queue; this subclass reuses
 * the application notification so the email is sent immediately with the
 * user's preferred locale and the Filament reset URL.
 */
class FilamentResetPasswordNotification extends ResetPasswordNotification {}
