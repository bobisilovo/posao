<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\WorkSessionStatus;
use App\Notifications\ResetPasswordNotification;
use App\Support\Transliteration;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['first_name', 'last_name', 'email', 'phone', 'address', 'locale', 'password', 'role', 'institution_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'institution_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isActive(): bool
    {
        return (bool) ($this->is_active ?? true);
    }

    public function hasWorkSessions(): bool
    {
        return $this->workSessions()->exists();
    }

    /**
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return HasMany<WorkSession, $this>
     */
    public function workSessions(): HasMany
    {
        return $this->hasMany(WorkSession::class);
    }

    /**
     * @return BelongsToMany<WorkSession, $this>
     */
    public function accompaniedWorkSessions(): BelongsToMany
    {
        return $this->belongsToMany(WorkSession::class, 'work_session_companions', 'user_id', 'work_session_id')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Absence, $this>
     */
    public function absences(): HasMany
    {
        return $this->hasMany(Absence::class);
    }

    /**
     * Tasks assigned to this employee (many-to-many).
     *
     * @return BelongsToMany<Task, $this>
     */
    public function assignedTasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_assignees', 'user_id', 'task_id')
            ->withTimestamps();
    }

    public function activeWorkSession(): ?WorkSession
    {
        return $this->workSessions()
            ->active()
            ->latest('arrived_at')
            ->latest('id')
            ->first();
    }

    public function todayElapsedSeconds(?CarbonInterface $at = null): int
    {
        return $this->workSessions()
            ->whereDate('arrived_at', now()->toDateString())
            ->where('approval_status', '!=', WorkSessionStatus::Rejected->value)
            ->get()
            ->sum(fn (WorkSession $session): int => $session->elapsedSeconds($at));
    }

    public function latestWorkSession(): ?WorkSession
    {
        return $this->workSessions()
            ->latest('arrived_at')
            ->latest('id')
            ->first();
    }

    public function isEmployee(): bool
    {
        return $this->role === UserRole::Employee;
    }

    public function getFilamentName(): string
    {
        return Transliteration::forLocale($this->full_name);
    }

    /**
     * Send the localized password reset notification.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->isActive() || ! $this->role->canAccessPanel()) {
            return false;
        }

        return $this->role === UserRole::SuperAdmin || $this->institution_id !== null;
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    /**
     * Get the locale saved for this account, falling back to the app locale.
     */
    public function preferredLocale(): string
    {
        $availableLocales = array_keys(config('app.available_locales', []));

        foreach ([$this->locale, app()->getLocale(), config('app.locale')] as $candidate) {
            if (is_string($candidate) && in_array($candidate, $availableLocales, true)) {
                return $candidate;
            }
        }

        return (string) config('app.fallback_locale');
    }

    /**
     * Build a fingerprint used to invalidate sessions when security data changes.
     */
    public function sessionStamp(): string
    {
        return hash('sha256', implode('|', [
            $this->getAuthPassword() ?? '',
            $this->role instanceof UserRole ? $this->role->value : (string) $this->role,
            $this->institution_id ?? '',
            $this->isActive() ? '1' : '0',
        ]));
    }

    /**
     * Limits a user query to accounts the actor may see.
     *
     * Super admins see every account. Other staff see accounts assigned to
     * their own institution. Regular users see nobody through this scope.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return $query;
        }

        if (! $actor->role->isStaff() || $actor->institution_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('institution_id', $actor->institution_id);
    }

    /**
     * Limit a user query to currently active accounts.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Limit a user query to inactive accounts.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }

    /**
     * Store email addresses in lowercase so lookups and uniqueness checks match.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value === null ? null : Str::lower(trim($value)),
            set: fn (?string $value): ?string => $value === null ? null : Str::lower(trim($value)),
        );
    }

    /**
     * Store names in canonical Latin script and display them per locale.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function firstName(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => Transliteration::canonical($value),
            set: fn (?string $value): ?string => Transliteration::canonical($value),
        );
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function lastName(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => Transliteration::canonical($value),
            set: fn (?string $value): ?string => Transliteration::canonical($value),
        );
    }

    /**
     * @return Attribute<string|null, string|null>
     */
    protected function address(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => Transliteration::canonical($value),
            set: fn (?string $value): ?string => Transliteration::canonical($value),
        );
    }
}
