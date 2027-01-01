<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\GeoDistance;
use App\Support\Transliteration;
use Database\Factories\InstitutionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'address', 'latitude', 'longitude', 'radius_meters', 'max_daily_hours', 'phone', 'email'])]
class Institution extends Model
{
    /** @use HasFactory<InstitutionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'radius_meters' => 'integer',
            'max_daily_hours' => 'float',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<WorkSite, $this>
     */
    public function workSites(): HasMany
    {
        return $this->hasMany(WorkSite::class);
    }

    /**
     * @return HasMany<WorkSite, $this>
     */
    public function activeWorkSites(): HasMany
    {
        return $this->workSites()->where('is_active', true);
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function distanceMetersFrom(float $latitude, float $longitude): ?float
    {
        if (! $this->hasLocation()) {
            return null;
        }

        return GeoDistance::meters(
            (float) $this->latitude,
            (float) $this->longitude,
            $latitude,
            $longitude,
        );
    }

    /**
     * Limit institutions to records the actor is allowed to see or manage.
     *
     * @param  Builder<Institution>  $query
     * @return Builder<Institution>
     */
    public function scopeVisibleTo(Builder $query, User $actor): Builder
    {
        if ($actor->role === UserRole::SuperAdmin) {
            return $query;
        }

        if (! $actor->role->isStaff() || $actor->institution_id === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereKey($actor->institution_id);
    }

    /**
     * Store institution email addresses in lowercase.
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
     * Store institution text in canonical Latin script and display per locale.
     *
     * @return Attribute<string, string>
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): string => Transliteration::toLatin($value),
            set: fn (string $value): string => Transliteration::toLatin($value),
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
